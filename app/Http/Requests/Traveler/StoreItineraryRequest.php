<?php

namespace App\Http\Requests\Traveler;

use Illuminate\Foundation\Http\FormRequest;

/** UC-09 Simpan Itinerary: judul wajib diisi (UT-14, ST-22). */
class StoreItineraryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isWisatawan();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['title' => preg_replace('/\s+/u', ' ', trim((string) $this->input('title')))]);
    }

    public function rules(): array
    {
        return ['title' => ['required', 'string', 'min:3', 'max:150']];
    }

    public function messages(): array
    {
        return [
            'title.required' => __('Judul itinerary wajib diisi.'),
            'title.min' => __('Judul itinerary minimal 3 karakter.'),
            'title.max' => __('Judul itinerary maksimal 150 karakter.'),
        ];
    }
}
