<?php

namespace App\Http\Requests\Admin;

use App\Models\Destination;
use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filter daftar data admin (pencarian, kategori, status). Nilai tidak valid diabaikan dengan pesan. */
class AdminListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['q' => trim((string) $this->input('q'))]);
    }

    public function rules(): array
    {
        $statuses = $this->routeIs('admin.reviews')
            ? [Review::STATUS_PENDING, Review::STATUS_APPROVED, Review::STATUS_REJECTED, 'semua']
            : [Destination::STATUS_PUBLISHED, Destination::STATUS_DRAFT];

        return [
            'q' => ['nullable', 'string', 'max:'.config('desanur.validation.search_max_length')],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', Rule::in($statuses)],
            // KNF-07 / NF-08: bantu Admin menemukan data yang belum diverifikasi.
            'verifikasi' => ['nullable', Rule::in(['belum', 'sudah'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** Filter tidak valid: kembali ke daftar tanpa filter (bukan halaman sebelumnya). */
    protected function getRedirectUrl()
    {
        return $this->url();
    }
}
