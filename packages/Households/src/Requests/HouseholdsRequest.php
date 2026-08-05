<?php

namespace Packages\Households\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Packages\Households\Models\Household;

class HouseholdsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $household = $this->route('household');

        return $household instanceof Household
            ? ($this->user()?->can('update', $household) ?? false)
            : ($this->user()?->can('create', Household::class) ?? false);
    }

    public function rules(): array
    {
        return [
            'property_id' => ['nullable', 'integer', 'exists:properties,id'],
            'household_name' => ['required', 'string', 'max:255'],
            'payment_status' => ['required', 'string', Rule::in(['current', 'pending', 'overdue', 'inactive'])],
            'primary_contact_id' => ['nullable', 'integer', 'exists:users,id'],
            'members' => ['array'],
            'members.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'members.*.relationship' => ['nullable', 'string', 'max:120'],
            'members.*.is_primary' => ['nullable', 'boolean'],
            'user_ids' => ['array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'occupants' => ['array'],
            'occupants.*.id' => ['nullable', 'integer', 'exists:occupants,id'],
            'occupants.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'occupants.*.name' => ['nullable', 'string', 'max:255'],
            'occupants.*.email' => ['nullable', 'email', 'max:255'],
            'occupants.*.phone' => ['nullable', 'string', 'max:80'],
            'occupants.*.relationship' => ['nullable', 'string', 'max:120'],
            'occupants.*.id_number' => ['nullable', 'string', 'max:120'],
            'occupants.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
