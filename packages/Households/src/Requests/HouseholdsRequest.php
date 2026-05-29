<?php

namespace Packages\Households\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Packages\Households\Models\Household;

class HouseholdsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Household::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'household_name' => ['required', 'string', 'max:255'],
            'payment_status' => ['required', 'string', Rule::in(['current', 'overdue', 'arrangement', 'suspended'])],
            'primary_contact_id' => ['nullable', 'integer', 'exists:users,id'],
            'user_ids' => ['array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ];
    }
}
