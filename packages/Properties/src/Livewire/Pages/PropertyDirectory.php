<?php

namespace Packages\Properties\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Properties\Contracts\PropertiesServiceContract;
use Packages\Properties\DTOs\PropertiesData;
use Packages\Properties\Models\Property;

#[Title('Properties')]
class PropertyDirectory extends Component
{
    public ?int $editingId = null;

    public string $property_number = '';

    public string $street = '';

    public ?string $section = null;

    public string $status = 'active';

    public function render(): View
    {
        $result = app(PropertiesServiceContract::class)->list();

        return view('properties::livewire.pages.property-directory', [
            'properties' => $result->data,
        ]);
    }

    public function save(): void
    {
        $data = $this->validate([
            'property_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('properties', 'property_number')->ignore($this->editingId),
            ],
            'street' => ['required', 'string', 'max:255'],
            'section' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'occupied', 'owned', 'vacant', 'inactive'])],
        ]);

        $property = $this->editingId ? Property::findOrFail($this->editingId) : null;
        $result = $property
            ? app(PropertiesServiceContract::class)->update($property, PropertiesData::fromArray($data))
            : app(PropertiesServiceContract::class)->create(PropertiesData::fromArray($data));

        $this->resetForm();
        session()->flash('status', $result->message);
    }

    public function edit(int $propertyId): void
    {
        $property = Property::findOrFail($propertyId);

        $this->editingId = $property->id;
        $this->property_number = $property->property_number;
        $this->street = $property->street;
        $this->section = $property->section;
        $this->status = $property->status;
    }

    public function delete(int $propertyId): void
    {
        Property::findOrFail($propertyId)->delete();
        session()->flash('status', 'Property deleted.');
    }

    public function resetForm(): void
    {
        $this->resetValidation();

        $this->editingId = null;
        $this->property_number = '';
        $this->street = '';
        $this->section = null;
        $this->status = 'active';
    }
}
