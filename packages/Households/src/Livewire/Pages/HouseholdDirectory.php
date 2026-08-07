<?php

namespace Packages\Households\Livewire\Pages;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Households\Contracts\HouseholdsServiceContract;
use Packages\Households\DTOs\HouseholdsData;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;

#[Title('Households')]
class HouseholdDirectory extends Component
{
    public ?int $editingId = null;

    public ?int $property_id = null;

    public string $household_name = '';

    public string $payment_status = 'current';

    public ?int $primary_contact_id = null;

    public array $members = [];

    public array $occupants = [];

    public function mount(): void
    {
        $this->resetForm();
    }

    public function render(): View
    {
        $result = app(HouseholdsServiceContract::class)->list();

        return view('households::livewire.pages.household-directory', [
            'households' => $result->data,
            'properties' => Property::query()->orderBy('property_number')->get(),
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function save(): void
    {
        $data = $this->validate([
            'property_id' => ['nullable', 'integer', 'exists:properties,id'],
            'household_name' => ['required', 'string', 'max:255'],
            'payment_status' => ['required', Rule::in(['current', 'pending', 'overdue', 'inactive'])],
            'primary_contact_id' => ['nullable', 'integer', 'exists:users,id'],
            'occupants' => ['array'],
            'occupants.*.id' => ['nullable', 'integer', 'exists:occupants,id'],
            'occupants.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'occupants.*.name' => ['nullable', 'string', 'max:255'],
            'occupants.*.email' => ['nullable', 'email', 'max:255'],
            'occupants.*.phone' => ['nullable', 'string', 'max:80'],
            'occupants.*.relationship' => ['nullable', 'string', 'max:120'],
            'occupants.*.id_number' => ['nullable', 'string', 'max:120'],
            'occupants.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $household = $this->editingId ? Household::findOrFail($this->editingId) : null;
        $result = $household
            ? app(HouseholdsServiceContract::class)->update($household, HouseholdsData::fromArray($data))
            : app(HouseholdsServiceContract::class)->create(HouseholdsData::fromArray($data));

        $this->resetForm();
        session()->flash('status', $result->message);
    }

    public function edit(int $householdId): void
    {
        $household = Household::with('occupants.user')->findOrFail($householdId);

        $this->editingId = $household->id;
        $this->property_id = $household->property_id;
        $this->household_name = $household->household_name;
        $this->payment_status = $household->payment_status;
        $this->primary_contact_id = $household->primary_contact_id;
        $this->occupants = $household->occupants
            ->map(fn (Occupant $occupant): array => [
                'id' => $occupant->id,
                'user_id' => $occupant->user_id,
                'name' => $occupant->name,
                'email' => $occupant->email,
                'phone' => $occupant->phone,
                'relationship' => $occupant->relationship,
                'id_number' => $occupant->id_number,
                'notes' => $occupant->notes,
            ])
            ->values()
            ->all();
    }

    public function delete(int $householdId): void
    {
        Household::findOrFail($householdId)->delete();
        session()->flash('status', 'Household deactivated.');
    }

    public function addMember(): void
    {
        $this->addOccupant();
    }

    public function removeMember(int $index): void
    {
        $this->removeOccupant($index);
    }

    public function addOccupant(): void
    {
        $this->occupants[] = $this->emptyOccupant();
    }

    public function removeOccupant(int $index): void
    {
        unset($this->occupants[$index]);
        $this->occupants = array_values($this->occupants);
    }

    public function resetForm(): void
    {
        $this->resetValidation();

        $this->editingId = null;
        $this->property_id = null;
        $this->household_name = '';
        $this->payment_status = 'current';
        $this->primary_contact_id = null;
        $this->members = [['user_id' => null, 'relationship' => null, 'is_primary' => false]];
        $this->occupants = [$this->emptyOccupant()];
    }

    private function emptyOccupant(): array
    {
        return [
            'id' => null,
            'user_id' => null,
            'name' => '',
            'email' => null,
            'phone' => null,
            'relationship' => null,
            'id_number' => null,
            'notes' => null,
        ];
    }
}
