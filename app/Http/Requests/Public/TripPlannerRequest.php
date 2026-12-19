<?php

namespace App\Http\Requests\Public;

use App\Models\Destination;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UC-08 Trip Planner (KF-08): durasi 3 jam / 5 jam / 1 hari dan budget wajib.
 * Destinasi pilihan harus berstatus published (destinasi draft tidak boleh disusun).
 */
class TripPlannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $budget = $this->input('budget');
        if (is_string($budget) && preg_match('/^[\d.,\s]+$/', $budget)) {
            $this->merge(['budget' => preg_replace('/[.,\s]/', '', $budget)]);
        }

        // Lokasi pengguna di luar Bali diabaikan (urutan dimulai dari destinasi pertama).
        $lat = $this->input('origin_lat');
        $lng = $this->input('origin_lng');
        if (! is_numeric($lat) || ! is_numeric($lng) || $lat < -9.2 || $lat > -8.0 || $lng < 114.4 || $lng > 115.8) {
            $this->merge(['origin_lat' => null, 'origin_lng' => null]);
        }
    }

    public function rules(): array
    {
        $b = config('desanur.validation.sanur_bounds');

        return [
            'duration' => ['required', Rule::in(array_keys(config('desanur.durations')))],
            'budget' => ['required', 'numeric', 'min:0', 'max:'.config('desanur.validation.budget_max')],
            'zone' => ['nullable', Rule::in(array_keys(config('desanur.zones')))],
            'interests' => ['nullable', 'array', 'max:'.count(config('desanur.interests'))],
            'interests.*' => ['distinct', Rule::in(array_keys(config('desanur.interests')))],
            'start' => ['nullable', 'date_format:H:i', 'after_or_equal:05:00', 'before_or_equal:21:00'],
            'autofill' => ['nullable', 'boolean'],
            'picks' => ['nullable', 'array', 'max:'.config('desanur.validation.max_picks')],
            'picks.*' => ['integer', 'distinct', Rule::exists('destinations', 'id')->where('status', Destination::STATUS_PUBLISHED)],
            // Lokasi pengguna (opsional) - dipakai hanya bila berada di sekitar Bali.
            'origin_lat' => ['nullable', 'numeric', 'between:-9.2,-8.0', 'required_with:origin_lng'],
            'origin_lng' => ['nullable', 'numeric', 'between:114.4,115.8', 'required_with:origin_lat'],
        ];
    }

    public function messages(): array
    {
        return [
            'duration.required' => __('Pilih durasi perjalanan (3 jam, 5 jam, atau 1 hari).'),
            'duration.in' => __('Durasi hanya boleh 3 jam, 5 jam, atau 1 hari.'),
            'budget.required' => __('Budget wajib diisi.'),
            'budget.min' => __('Budget tidak boleh negatif.'),
            'budget.max' => __('Budget maksimal Rp100.000.000.'),
            'start.after_or_equal' => __('Jam mulai paling awal 05:00.'),
            'start.before_or_equal' => __('Jam mulai paling lambat 21:00.'),
            'picks.max' => __('Maksimal :max destinasi pilihan.'),
            'picks.*.exists' => __('Salah satu destinasi pilihan tidak tersedia lagi.'),
        ];
    }

    protected function getRedirectUrl()
    {
        return route('planner.index');
    }
}
