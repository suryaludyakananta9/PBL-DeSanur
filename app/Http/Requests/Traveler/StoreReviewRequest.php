<?php

namespace App\Http\Requests\Traveler;

use Illuminate\Foundation\Http\FormRequest;

/**
 * UC-11 Beri Review (KF-11): rating 1–5 dan komentar wajib (UT-12, ST-27).
 * Komentar disimpan apa adanya; saat ditampilkan Blade meng-escape isinya
 * sehingga <script> tampil sebagai teks biasa (SC-05).
 */
class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isWisatawan();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['comment' => trim((string) $this->input('comment'))]);
    }

    public function rules(): array
    {
        $v = config('desanur.validation');

        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:'.$v['comment_min'], 'max:'.$v['comment_max']],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => __('Rating wajib dipilih.'),
            'rating.integer' => __('Rating harus berupa angka 1 sampai 5.'),
            'rating.between' => __('Rating harus bernilai 1 sampai 5.'),
            'comment.required' => __('Komentar wajib diisi.'),
            'comment.min' => __('Komentar minimal :min karakter.'),
            'comment.max' => __('Komentar maksimal :max karakter.'),
        ];
    }
}
