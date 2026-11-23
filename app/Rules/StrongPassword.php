<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Kebijakan password kuat (weak_password_detection, NIST SP 800-63B):
 * - tidak termasuk daftar password umum/bocor (resources/data/common-passwords.txt);
 * - bukan pola mudah ditebak: satu karakter berulang (aaaaaaaa) atau urutan (12345678, abcdefgh);
 * - tidak memuat bagian nama atau email pemilik akun.
 * Panjang minimal/maksimal diatur terpisah (SRS: minimal 8 karakter).
 */
class StrongPassword implements DataAwareRule, ValidationRule
{
    private array $data = [];

    private static ?array $common = null;

    /** @param  array<string, string>  $context  nilai nama/email pengguna yang sudah tersimpan (mis. saat ganti password) */
    public function __construct(private array $context = []) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = (string) $value;
        $lower = Str::lower($password);

        if (in_array($lower, self::commonPasswords(), true)) {
            $fail(__('Password terlalu umum dan mudah ditebak. Gunakan kombinasi kata lain.'));

            return;
        }
        if (preg_match('/^(.)\1+$/u', $password) || self::isSequence($lower)) {
            $fail(__('Password tidak boleh berupa karakter berulang atau urutan (mis. 12345678, abcdefgh).'));

            return;
        }

        $email = (string) ($this->data['email'] ?? $this->context['email'] ?? '');
        $name = (string) ($this->data['name'] ?? $this->context['name'] ?? '');
        $tokens = array_merge(
            [Str::before(Str::lower($email), '@')],
            preg_split('/[\s.\'\-]+/u', Str::lower($name)) ?: []
        );
        foreach ($tokens as $token) {
            if (mb_strlen($token) >= 4 && str_contains($lower, $token)) {
                $fail(__('Password tidak boleh memuat nama atau email kamu.'));

                return;
            }
        }
    }

    public static function commonPasswords(): array
    {
        if (self::$common === null) {
            $file = resource_path('data/common-passwords.txt');
            $lines = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
            self::$common = array_values(array_filter(array_map(fn ($l) => Str::lower(trim($l)), $lines), fn ($l) => $l !== '' && ! str_starts_with($l, '#')));
        }

        return self::$common;
    }

    private static function isSequence(string $value): bool
    {
        $chars = mb_str_split($value);
        if (count($chars) < 6) {
            return false;
        }
        $up = $down = true;
        for ($i = 1; $i < count($chars); $i++) {
            $diff = mb_ord($chars[$i]) - mb_ord($chars[$i - 1]);
            $up = $up && $diff === 1;
            $down = $down && $diff === -1;
        }

        return $up || $down;
    }
}
