<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** UC-13 Kelola Kategori (KF-13, ST-31, ST-33). */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) $this->input('name')));
        $this->merge([
            'name' => $name,
            'slug' => Str::slug((string) ($this->input('slug') ?: $name)),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : null,
        ]);
    }

    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'min:3', 'max:100', Rule::unique('categories', 'name')->ignore($category?->id)],
            'slug' => [Rule::requiredIf(fn () => filled($this->input('name'))), 'nullable', 'string', 'max:100', 'alpha_dash:ascii', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Nama kategori wajib diisi.'),
            'name.unique' => __('Nama kategori sudah ada.'),
            'slug.unique' => __('Slug kategori sudah dipakai.'),
        ];
    }

    /** Slug lima kategori resmi tidak boleh diubah karena dipakai fitur Event & Kuliner, Explore, dan minat. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $category = $this->route('category');
            if ($category instanceof Category && $category->isOfficial() && $this->input('slug') !== $category->slug) {
                $validator->errors()->add('slug', __('Slug kategori resmi ":name" tidak dapat diubah.', ['name' => $category->name]));
            }
        }];
    }
}
