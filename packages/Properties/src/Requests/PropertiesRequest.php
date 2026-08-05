<?php

namespace Packages\Properties\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Packages\Properties\Models\Property;

class PropertiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $property instanceof Property
            ? ($this->user()?->can('update', $property) ?? false)
            : ($this->user()?->can('create', Property::class) ?? false);
    }

    public function rules(): array
    {
        $propertyId = $this->route('property')?->id ?? $this->route('property');

        return [
            'property_number' => ['required', 'string', 'max:255', Rule::unique('properties')->ignore($propertyId)],
            'street' => ['required', 'string', 'max:255'],
            'section' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['active', 'occupied', 'owned', 'vacant', 'inactive'])],
        ];
    }
}
