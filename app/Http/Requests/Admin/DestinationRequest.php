<?php

namespace App\Http\Requests\Admin;

use App\Models\Destination;
use App\Rules\SafeUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * UC-12 Kelola Destinasi (KF-12) - juga dipakai untuk data Event & Kuliner (UC-13).
 * Seluruh kolom tabel destinations (SRS 5.1.1) divalidasi di sisi server (ST-30, SC-03).
 */
class DestinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? preg_replace('/\s+/u', ' ', trim($v)) : $v;

        $this->merge([
            'name' => $clean($this->input('name')),
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('name'))),
            'address' => $clean($this->input('address')),
            'opening_hours' => $clean($this->input('opening_hours')),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
            'source_url' => is_string($this->input('source_url')) ? trim($this->input('source_url')) : $this->input('source_url'),
            // Koma desimal (mis. -8,6905) diubah menjadi titik.
            'latitude' => is_string($this->input('latitude')) ? str_replace(',', '.', trim($this->input('latitude'))) : $this->input('latitude'),
            'longitude' => is_string($this->input('longitude')) ? str_replace(',', '.', trim($this->input('longitude'))) : $this->input('longitude'),
        ]);
    }

    public function rules(): array
    {
        $v = config('desanur.validation');
        $b = $v['sanur_bounds'];
        $destination = $this->route('destination');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'slug' => [Rule::requiredIf(fn () => filled($this->input('name'))), 'nullable', 'string', 'max:150', 'alpha_dash:ascii', Rule::unique('destinations', 'slug')->ignore($destination?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'required_with:longitude', 'between:'.$b['lat_min'].','.$b['lat_max']],
            'longitude' => ['nullable', 'numeric', 'required_with:latitude', 'between:'.$b['lng_min'].','.$b['lng_max']],
            'price_min' => ['nullable', 'numeric', 'min:0', 'max:'.$v['price_max'], 'required_with:price_max'],
            'price_max' => ['nullable', 'numeric', 'min:0', 'max:'.$v['price_max'], 'gte:price_min'],
            'opening_hours' => ['nullable', 'string', 'max:100'],
            'estimated_visit_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'status' => ['required', Rule::in([Destination::STATUS_PUBLISHED, Destination::STATUS_DRAFT])],
            'source_url' => ['nullable', new SafeUrl(255)],
            'verified' => ['nullable', 'boolean'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'distinct', 'exists:facilities,id'],
            'images' => ['nullable', 'array', 'max:'.$v['max_images']],
            'images.*' => ['file', 'image', 'mimes:'.implode(',', $v['image_mimes']), 'max:'.$v['image_max_kb'], 'dimensions:min_width=300,min_height=200,max_width=8000,max_height=8000'],
            'image_urls' => ['nullable', 'string', 'max:3000'],
            'alt' => ['nullable', 'array'],
            'alt.*' => ['nullable', 'string', 'max:150'],
            'order' => ['nullable', 'array'],
            'order.*' => ['nullable', 'integer', 'min:0', 'max:99'],
        ];
    }

    public function messages(): array
    {
        $b = config('desanur.validation.sanur_bounds');

        return [
            'name.required' => __('Nama destinasi wajib diisi.'),
            'category_id.required' => __('Kategori wajib dipilih.'),
            'slug.unique' => __('Slug sudah dipakai destinasi lain. Ubah nama atau slug.'),
            'slug.alpha_dash' => __('Slug hanya boleh berisi huruf, angka, dan tanda hubung.'),
            'latitude.between' => __('Latitude harus berada di kawasan Sanur (:min sampai :max).', ['min' => $b['lat_min'], 'max' => $b['lat_max']]),
            'longitude.between' => __('Longitude harus berada di kawasan Sanur (:min sampai :max).', ['min' => $b['lng_min'], 'max' => $b['lng_max']]),
            'latitude.required_with' => __('Latitude wajib diisi bila longitude diisi.'),
            'longitude.required_with' => __('Longitude wajib diisi bila latitude diisi.'),
            'price_min.required_with' => __('Harga minimum wajib diisi bila harga maksimum diisi.'),
            'price_max.gte' => __('Harga maksimum harus lebih besar atau sama dengan harga minimum.'),
            'status.in' => __('Status destinasi hanya boleh published atau draft.'),
            'images.max' => __('Maksimal :max gambar dalam sekali unggah.'),
            'images.*.mimes' => __('Gambar harus berformat JPG, PNG, atau WEBP.'),
            'images.*.max' => __('Ukuran gambar maksimal 3 MB.'),
            'images.*.dimensions' => __('Ukuran gambar minimal 300 × 200 piksel.'),
        ];
    }

    /** Validasi tiap baris URL gambar (hanya http/https). */
    public function after(): array
    {
        return [function (Validator $validator) {
            $urls = $this->imageUrls();
            if (count($urls) > config('desanur.validation.max_images')) {
                $validator->errors()->add('image_urls', __('Maksimal :count URL gambar.', ['count' => config('desanur.validation.max_images')]));
            }
            foreach ($urls as $i => $url) {
                (new SafeUrl(255))->validate('image_urls', $url, function ($message) use ($validator, $i) {
                    $validator->errors()->add('image_urls', __('Baris :line: :message', ['line' => $i + 1, 'message' => str_ireplace(':attribute', __('URL gambar'), $message)]));
                });
            }
        }];
    }

    /** @return string[] */
    public function imageUrls(): array
    {
        return array_values(preg_split('/\s+/', (string) $this->input('image_urls'), -1, PREG_SPLIT_NO_EMPTY));
    }

    /** Kolom yang disimpan ke tabel destinations. */
    public function destinationFields(?Destination $destination = null): array
    {
        $fields = collect($this->validated())->only([
            'category_id', 'name', 'slug', 'description', 'address', 'latitude', 'longitude', 'price_min',
            'price_max', 'opening_hours', 'estimated_visit_minutes', 'status', 'source_url',
        ])->all();

        // KNF-07: tanggal verifikasi diisi saat admin menandai data terverifikasi.
        $fields['verified_at'] = $this->boolean('verified') ? ($destination?->verified_at ?? now()) : null;

        return $fields;
    }
}
