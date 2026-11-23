<?php

namespace App\Http\Requests\Admin;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC-14 Moderasi Review: keputusan approve atau reject (KF-14). */
class ModerateReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::in([Review::STATUS_APPROVED, Review::STATUS_REJECTED])]];
    }

    public function messages(): array
    {
        return ['status.in' => 'Keputusan moderasi hanya approve atau reject.'];
    }
}
