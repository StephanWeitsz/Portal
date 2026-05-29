<?php

namespace Packages\Ownerships\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Packages\Ownerships\Models\Ownership;

class OwnershipsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Ownership::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'owner_id' => ['required', 'integer', 'exists:users,id'],
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'ownership_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ];
    }
}
