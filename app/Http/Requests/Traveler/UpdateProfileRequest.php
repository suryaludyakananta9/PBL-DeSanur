<?php

namespace App\Http\Requests\Traveler;

use App\Rules\PersonName;
use App\Rules\StrongPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Kelola profil sederhana Wisatawan (Aktor Wisatawan, SRS 1.3). */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isWisatawan();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('name'))),
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        $v = config('desanur.validation');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100', new PersonName],
            'email' => ['required', 'string', 'ascii', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($this->user()->id)],
            // Mengganti email atau password wajib memasukkan password saat ini.
            'current_password' => [
                Rule::requiredIf(fn () => $this->filled('password') || $this->input('email') !== $this->user()->email),
                'nullable', 'string', 'current_password',
            ],
            'password' => array_values(array_filter([
                'nullable', 'string', 'min:'.$v['password_min'], 'max:'.$v['password_max'], 'confirmed', 'different:current_password',
                new StrongPassword(['name' => $this->user()->name, 'email' => $this->user()->email]),
                config('security.password.check_breached') ? Password::min($v['password_min'])->uncompromised() : null,
            ])),
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => __('Email sudah terdaftar.'),
            'email.ascii' => __('Email hanya boleh berisi huruf latin, angka, dan simbol standar.'),
            'current_password.required' => __('Masukkan password saat ini untuk mengganti email atau password.'),
            'current_password.current_password' => __('Password saat ini salah.'),
            'password.min' => __('Password minimal 8 karakter.'),
            'password.confirmed' => __('Konfirmasi password tidak cocok.'),
            'password.different' => __('Password baru harus berbeda dari password saat ini.'),
        ];
    }
}
