<?php

namespace Packages\Ownerships\Livewire\Pages;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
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
            'properties' => $this->propertyQuery()->get(),
            'users' => $this->userQuery()->get(),
            'linkedPropertyIds' => auth()->user()?->linkedPropertyIds() ?? collect(),
            'canViewAllCommunityData' => auth()->user()?->canViewAllCommunityData() ?? false,
        ]);
    }

    public function save(): void
    {
        abort_unless(auth()->user()->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']), 403);
        $this->authorize($this->editingId ? 'update' : 'create', Ownership::class);

        $data = $this->validate([
            'owner_id' => ['required', 'integer', 'exists:users,id'],
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'ownership_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ]);

        $this->authorizeLinkedProperty((int) $data['property_id']);
        $this->authorizeLinkedOwner((int) $data['owner_id']);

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
        abort_unless(auth()->user()->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']), 403);
        $ownership = $this->ownershipQuery()->findOrFail($ownershipId);

        $this->authorize('update', Ownership::class);

        app(OwnershipsServiceContract::class)->end($ownership);

        session()->flash('status', 'Ownership ended.');
    }

    public function delete(int $ownershipId): void
    {
        abort_unless(auth()->user()->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']), 403);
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
        $this->owner_id = auth()->user()?->canViewAllCommunityData() ? null : auth()->id();
        $this->property_id = auth()->user()?->canViewAllCommunityData()
            ? null
            : auth()->user()?->linkedPropertyIds()->first();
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

    private function propertyQuery()
    {
        $query = Property::query()->orderBy('property_number')->orderBy('street');

        if (! auth()->user()?->canViewAllCommunityData()) {
            $query->whereIn('id', auth()->user()?->linkedPropertyIds() ?? []);
        }

        return $query;
    }

    private function userQuery()
    {
        if (! auth()->user()?->canViewAllCommunityData()) {
            return User::query()->whereKey(auth()->id())->orderBy('name');
        }

        return User::query()->orderBy('name');
    }

    private function authorizeLinkedProperty(int $propertyId): void
    {
        if (auth()->user()?->canViewAllCommunityData()) {
            return;
        }

        abort_unless((auth()->user()?->linkedPropertyIds() ?? collect())->contains($propertyId), 403);
    }

    private function authorizeLinkedOwner(int $ownerId): void
    {
        if (auth()->user()?->canViewAllCommunityData() || $ownerId === auth()->id()) {
            return;
        }

        throw ValidationException::withMessages([
            'owner_id' => 'You can only manage your own ownership record.',
        ]);
    }
}
