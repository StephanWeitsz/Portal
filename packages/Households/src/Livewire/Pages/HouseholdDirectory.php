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
            'members' => ['array'],
            'members.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'members.*.relationship' => ['nullable', 'string', 'max:80'],
            'members.*.is_primary' => ['boolean'],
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
        $household = Household::with('users')->findOrFail($householdId);

        $this->editingId = $household->id;
        $this->property_id = $household->property_id;
        $this->household_name = $household->household_name;
        $this->payment_status = $household->payment_status;
        $this->primary_contact_id = $household->primary_contact_id;
        $this->members = $household->users
            ->map(fn (User $user): array => [
                'user_id' => $user->id,
                'relationship' => $user->pivot->relationship,
                'is_primary' => (bool) $user->pivot->is_primary,
            ])
            ->values()
            ->all();
    }

    public function delete(int $householdId): void
    {
        Household::findOrFail($householdId)->delete();
        session()->flash('status', 'Household deleted.');
    }

    public function addMember(): void
    {
        $this->members[] = ['user_id' => null, 'relationship' => null, 'is_primary' => false];
    }

    public function removeMember(int $index): void
    {
        unset($this->members[$index]);
        $this->members = array_values($this->members);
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
    }
}
