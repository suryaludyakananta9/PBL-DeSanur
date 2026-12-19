<?php

namespace App\Http\Requests\Admin;

use App\Models\Destination;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC-12 Ubah Status: hanya published atau draft (UT-13). */
class DestinationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::in([Destination::STATUS_PUBLISHED, Destination::STATUS_DRAFT])]];
    }

    public function messages(): array
    {
        return ['status.in' => 'Status destinasi hanya boleh published atau draft.'];
    }
}
