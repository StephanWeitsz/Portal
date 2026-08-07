<?php

namespace Packages\Ownerships\Livewire\Pages;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Ownerships\Contracts\OwnershipsServiceContract;
use Packages\Ownerships\DTOs\OwnershipsData;
use Packages\Ownerships\Models\Ownership;
use Packages\Properties\Models\Property;

#[Title('Ownerships')]
class OwnershipDirectory extends Component
{
    use AuthorizesRequests;

    public ?int $editingId = null;

    public ?int $owner_id = null;

    public ?int $property_id = null;

    public ?string $start_date = null;

    public ?string $end_date = null;

    public float|string $ownership_percentage = 100;

    public function mount(): void
    {
        $this->authorize('viewAny', Ownership::class);
        $this->resetForm();
    }

    public function render(): View
    {
        return view('ownerships::livewire.pages.ownership-directory', [
            'ownerships' => $this->ownershipQuery()->get(),
            'properties' => Property::query()->orderBy('property_number')->orderBy('street')->get(),
            'users' => User::query()->orderBy('name')->get(),
            'linkedPropertyIds' => auth()->user()?->linkedPropertyIds() ?? collect(),
        ]);
    }

    public function save(): void
    {
        $this->authorize($this->editingId ? 'update' : 'create', Ownership::class);

        $data = $this->validate([
            'owner_id' => ['required', 'integer', 'exists:users,id'],
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'ownership_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ]);

        $ownershipData = new OwnershipsData(
            owner_id: $data['owner_id'],
            property_id: $data['property_id'],
            start_date: $data['start_date'],
            end_date: $data['end_date'] ?? null,
            ownership_percentage: (float) $data['ownership_percentage'],
        );

        $ownership = $this->editingId ? $this->ownershipQuery()->findOrFail($this->editingId) : null;

        $result = $ownership
            ? app(OwnershipsServiceContract::class)->update($ownership, $ownershipData)
            : app(OwnershipsServiceContract::class)->create($ownershipData);

        $this->resetForm();
        session()->flash('status', $result->message);
    }

    public function edit(int $ownershipId): void
    {
        $ownership = $this->ownershipQuery()->findOrFail($ownershipId);

        $this->authorize('update', Ownership::class);

        $this->editingId = $ownership->id;
        $this->owner_id = $ownership->owner_id;
        $this->property_id = $ownership->property_id;
        $this->start_date = $ownership->start_date?->toDateString();
        $this->end_date = $ownership->end_date?->toDateString();
        $this->ownership_percentage = (string) $ownership->ownership_percentage;
    }

    public function end(int $ownershipId): void
    {
        $ownership = $this->ownershipQuery()->findOrFail($ownershipId);

        $this->authorize('update', Ownership::class);

        app(OwnershipsServiceContract::class)->end($ownership);

        session()->flash('status', 'Ownership ended.');
    }

    public function delete(int $ownershipId): void
    {
        $ownership = $this->ownershipQuery()->findOrFail($ownershipId);

        $this->authorize('delete', Ownership::class);

        $result = app(OwnershipsServiceContract::class)->delete($ownership);

        if ($this->editingId === $ownershipId) {
            $this->resetForm();
        }

        session()->flash('status', $result->message);
    }

    public function resetForm(): void
    {
        $this->resetValidation();

        $this->editingId = null;
        $this->owner_id = null;
        $this->property_id = null;
        $this->start_date = now()->toDateString();
        $this->end_date = null;
        $this->ownership_percentage = 100;
    }

    private function ownershipQuery()
    {
        $query = Ownership::query()
            ->with(['owner', 'property'])
            ->orderByDesc('start_date');

        if (! auth()->user()?->canViewAllCommunityData()) {
            $query->whereIn('property_id', auth()->user()?->linkedPropertyIds() ?? []);
        }

        return $query;
    }
}
