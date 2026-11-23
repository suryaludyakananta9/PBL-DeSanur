<?php

namespace App\Http\Requests\Auth;

use App\Rules\PersonName;
use App\Rules\StrongPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * UC-01 Registrasi (KF-01).
 * Validasi: kelengkapan, format email, keunikan email, password minimal 8 karakter,
 * dan kesamaan konfirmasi password (UT-02, ST-02, ST-03).
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            // ascii: email dengan huruf mirip (homoglyph/Unicode) ditolak agar tidak ada dua akun "kembar" (semantic_confusion).
            'email' => ['required', 'string', 'ascii', 'email:rfc', 'max:150', 'unique:users,email'],
            'password' => array_values(array_filter([
                'required', 'string', 'min:'.$v['password_min'], 'max:'.$v['password_max'], 'confirmed',
                new StrongPassword,
                config('security.password.check_breached') ? Password::min($v['password_min'])->uncompromised() : null,
            ])),
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Nama wajib diisi.'),
            'email.required' => __('Email wajib diisi.'),
            'email.email' => __('Format email tidak valid.'),
            'email.unique' => __('Email sudah terdaftar.'),
            'email.ascii' => __('Email hanya boleh berisi huruf latin, angka, dan simbol standar.'),
            'password.required' => __('Password wajib diisi.'),
            'password.min' => __('Password minimal 8 karakter.'),
            'password.confirmed' => __('Konfirmasi password tidak cocok.'),
            'password_confirmation.required' => __('Konfirmasi password wajib diisi.'),
        ];
    }
}
