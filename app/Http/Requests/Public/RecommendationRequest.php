<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UC-07 Rekomendasi Rule-Based (KF-07).
 * Budget bersifat WAJIB (UT-04, ST-15); durasi, lokasi, dan minat opsional
 * tetapi hanya menerima nilai yang terdaftar di config/desanur.php.
 */
class RecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // "150.000" atau "150,000" -> 150000
        $budget = $this->input('budget');
        if (is_string($budget) && preg_match('/^[\d.,\s]+$/', $budget)) {
            $this->merge(['budget' => preg_replace('/[.,\s]/', '', $budget)]);
        }
    }

    public function rules(): array
    {
        return [
            'budget' => ['required', 'numeric', 'min:0', 'max:'.config('desanur.validation.budget_max')],
            'duration' => ['nullable', Rule::in(array_keys(config('desanur.durations')))],
            'zone' => ['nullable', Rule::in(array_keys(config('desanur.zones')))],
            'interests' => ['nullable', 'array', 'max:'.count(config('desanur.interests'))],
            'interests.*' => ['distinct', Rule::in(array_keys(config('desanur.interests')))],
        ];
    }

    public function messages(): array
    {
        return [
            'budget.required' => __('Budget wajib diisi karena kriteria budget bersifat wajib.'),
            'budget.numeric' => __('Budget harus berupa angka (Rupiah).'),
            'budget.min' => __('Budget tidak boleh negatif.'),
            'budget.max' => __('Budget maksimal Rp100.000.000.'),
        ];
    }

    /** Kembali ke form rekomendasi dengan isian sebelumnya. */
    protected function getRedirectUrl()
    {
        return route('recommendation');
    }
}
