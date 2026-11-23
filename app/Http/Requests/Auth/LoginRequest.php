<?php

namespace App\Http\Requests\Auth;

use App\Support\Security\SecurityLog;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * UC-02 Login (KF-02).
 * - Validasi format di server (KNF-01).
 * - Verifikasi email & password ke database (password_hash).
 * - Pembatasan percobaan: 5 kali gagal per email + IP, lalu dikunci 1 menit (anti brute force).
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:150'],
            'password' => ['required', 'string', 'max:'.config('desanur.validation.password_max')],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => __('Email wajib diisi.'),
            'email.email' => __('Format email tidak valid.'),
            'password.required' => __('Password wajib diisi.'),
        ];
    }

    /** UC-02 langkah 4: verifikasi data ke database. */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'))) {
            foreach ($this->throttleKeys() as $name => $key) {
                RateLimiter::hit($key, (int) config("security.login_throttle.$name.decay"));
            }
            SecurityLog::event('login_failed', ['email' => $this->string('email')->limit(150)->toString()], 'notice', $this);

            // UC-02 alur alternatif: pesan sama untuk email tidak terdaftar maupun password salah
            // (tidak membocorkan email mana yang terdaftar).
            throw ValidationException::withMessages([
                'email' => __('Email atau password tidak cocok.'),
            ]);
        }

        RateLimiter::clear($this->throttleKeys()['per_email_ip']);
        RateLimiter::clear($this->throttleKeys()['per_email']);
    }

    /**
     * Tiga lapis pembatasan (weak_password_detection: brute force, rotasi IP, credential stuffing).
     */
    public function ensureIsNotRateLimited(): void
    {
        foreach ($this->throttleKeys() as $name => $key) {
            if (! RateLimiter::tooManyAttempts($key, (int) config("security.login_throttle.$name.attempts"))) {
                continue;
            }

            event(new Lockout($this));
            $seconds = RateLimiter::availableIn($key);
            SecurityLog::event('login_locked', ['limit' => $name, 'retry_after' => $seconds], 'warning', $this);
            $wait = $seconds >= 60 ? __(':count menit', ['count' => ceil($seconds / 60)]) : __(':count detik', ['count' => $seconds]);

            throw ValidationException::withMessages([
                'email' => __('Terlalu banyak percobaan login. Coba lagi dalam :wait.', ['wait' => $wait]),
            ]);
        }
    }

    /** @return array{per_email_ip: string, per_email: string, per_ip: string} */
    public function throttleKeys(): array
    {
        $email = Str::transliterate($this->string('email')->lower()->toString());

        return [
            'per_email_ip' => 'login:'.$email.'|'.$this->ip(),
            'per_email' => 'login-email:'.sha1($email),
            'per_ip' => 'login-ip:'.$this->ip(),
        ];
    }
}
