<?php

namespace Packages\Occupancy\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Packages\Occupancy\Models\Occupancy;

class OccupancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Occupancy::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'resident_id' => ['required', 'integer', 'exists:users,id'],
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'string', Rule::in(['tenant', 'owner'])],
        ];
    }
}
