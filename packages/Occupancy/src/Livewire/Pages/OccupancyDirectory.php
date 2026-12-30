<?php

namespace Packages\Occupancy\Livewire\Pages;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Occupancy\Contracts\OccupancyServiceContract;
use Packages\Occupancy\DTOs\OccupancyData;
use Packages\Occupancy\Models\Occupancy;
use Packages\Properties\Models\Property;

#[Title('Residents')]
class OccupancyDirectory extends Component
{
    use AuthorizesRequests;

    public ?int $editingId = null;

    public ?int $resident_id = null;

    public string $userSearch = '';

    public string $recordSearch = '';

    public string $occupant_name = '';

    public ?string $occupant_email = null;

    public ?string $occupant_phone = null;

    public ?string $occupant_id_number = null;

    public ?string $occupant_relationship = null;

    public ?string $occupant_notes = null;

    public ?int $property_id = null;

    public ?string $start_date = null;

    public ?string $end_date = null;

    public string $status = 'resident';

    public function mount(): void
    {
        $this->authorize('viewAny', Occupancy::class);
        $this->resetForm();
        $this->recordSearch = session('reviewSearch', '');
    }

    public function updatedUserSearch(): void
    {
        $this->resident_id = null;
    }

    public function clearRecordSearch(): void
    {
        $this->recordSearch = '';
    }

    public function selectLinkedUser(int $userId): void
    {
        $user = $this->userOptions()->findOrFail($userId);

        $this->resident_id = $user->id;
        $this->userSearch = "{$user->name} - {$user->email}";
        $this->occupant_name = $this->occupant_name ?: $user->name;
        $this->occupant_email = $this->occupant_email ?: $user->email;
    }

    public function clearLinkedUser(): void
    {
        $this->resident_id = null;
        $this->userSearch = '';
    }

    public function render(): View
    {
        return view('occupancy::livewire.pages.occupancy-directory', [
            'occupancies' => $this->occupancyQuery()->get(),
            'properties' => $this->propertyQuery()->get(),
            'users' => $this->userOptions()->limit(10)->get(),
            'statuses' => $this->statuses(),
            'linkedPropertyIds' => auth()->user()?->linkedPropertyIds() ?? collect(),
            'canViewAllCommunityData' => auth()->user()?->canViewAllCommunityData() ?? false,
        ]);
    }

    public function save(): void
    {
        $this->authorize($this->editingId ? 'update' : 'create', Occupancy::class);

        $data = $this->validate([
            'resident_id' => ['nullable', 'integer', 'exists:users,id'],
            'occupant_name' => ['required', 'string', 'max:255'],
            'occupant_email' => ['nullable', 'email', 'max:255'],
            'occupant_phone' => ['nullable', 'string', 'max:80'],
            'occupant_id_number' => ['nullable', 'string', 'max:120'],
            'occupant_relationship' => ['nullable', 'string', 'max:120'],
            'occupant_notes' => ['nullable', 'string', 'max:2000'],
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'string', Rule::in(array_keys($this->statuses()))],
        ]);

        $this->authorizeLinkedProperty((int) $data['property_id']);
        abort_if(Occupancy::where('property_id', $data['property_id'])->whereNotNull('household_role')->whereNull('end_date')->exists(), 403);
        $this->authorizeLinkedUser($data['resident_id'] ?? null);

        $occupancyData = new OccupancyData(
            resident_id: $data['resident_id'] ?? null,
            property_id: $data['property_id'],
            start_date: $data['start_date'],
            end_date: $data['end_date'] ?? null,
            status: $data['status'],
            occupant_name: $data['occupant_name'],
            occupant_email: $data['occupant_email'] ?? null,
            occupant_phone: $data['occupant_phone'] ?? null,
            occupant_id_number: $data['occupant_id_number'] ?? null,
            occupant_relationship: $data['occupant_relationship'] ?? null,
            occupant_notes: $data['occupant_notes'] ?? null,
        );

        $occupancy = $this->editingId ? $this->occupancyQuery()->findOrFail($this->editingId) : null;

        abort_if($occupancy?->household_role, 403);
        $result = $occupancy
            ? app(OccupancyServiceContract::class)->update($occupancy, $occupancyData)
            : app(OccupancyServiceContract::class)->create($occupancyData);

        $this->resetForm();
        session()->flash('status', $result->message);
    }

    public function edit(int $occupancyId): void
    {
        $occupancy = $this->occupancyQuery()->with('occupant')->findOrFail($occupancyId);

        $this->authorize('update', Occupancy::class);
        abort_if($occupancy->household_role, 403);

        $this->editingId = $occupancy->id;
        $this->resident_id = $occupancy->occupant?->user_id ?? $occupancy->resident_id;
        $this->userSearch = $occupancy->occupant?->user
            ? "{$occupancy->occupant->user->name} - {$occupancy->occupant->user->email}"
            : ($occupancy->resident ? "{$occupancy->resident->name} - {$occupancy->resident->email}" : '');
        $this->occupant_name = $occupancy->occupant?->name ?? $occupancy->resident?->name ?? '';
        $this->occupant_email = $occupancy->occupant?->email ?? $occupancy->resident?->email;
        $this->occupant_phone = $occupancy->occupant?->phone;
        $this->occupant_id_number = $occupancy->occupant?->id_number;
        $this->occupant_relationship = $occupancy->occupant?->relationship;
        $this->occupant_notes = $occupancy->occupant?->notes;
        $this->property_id = $occupancy->property_id;
        $this->start_date = $occupancy->start_date?->toDateString();
        $this->end_date = $occupancy->end_date?->toDateString();
        $this->status = $occupancy->status;
    }

    public function end(int $occupancyId): void
    {
        $occupancy = $this->occupancyQuery()->findOrFail($occupancyId);

        $this->authorize('update', Occupancy::class);
        abort_if($occupancy->household_role, 403);

        app(OccupancyServiceContract::class)->end($occupancy);

        session()->flash('status', 'Resident record ended.');
    }

    public function delete(int $occupancyId): void
    {
        $occupancy = $this->occupancyQuery()->findOrFail($occupancyId);

        $this->authorize('delete', Occupancy::class);
        abort_if($occupancy->household_role, 403);

        $result = app(OccupancyServiceContract::class)->delete($occupancy);

        if ($this->editingId === $occupancyId) {
            $this->resetForm();
        }

        session()->flash('status', $result->message);
    }

    public function resetForm(): void
    {
        $this->resetValidation();

        $this->editingId = null;
        $this->resident_id = null;
        $this->userSearch = '';
        $this->occupant_name = '';
        $this->occupant_email = null;
        $this->occupant_phone = null;
        $this->occupant_id_number = null;
        $this->occupant_relationship = null;
        $this->occupant_notes = null;
        $this->property_id = auth()->user()?->canViewAllCommunityData()
            ? null
            : auth()->user()?->linkedPropertyIds()->first();
        $this->start_date = now()->toDateString();
        $this->end_date = null;
        $this->status = 'resident';
    }

    private function statuses(): array
    {
        return [
            'resident' => 'Resident',
            'owner' => 'Owner',
            'tenant' => 'Tenant',
        ];
    }

    private function occupancyQuery()
    {
        $query = Occupancy::query()
            ->with(['occupant.user', 'resident', 'property'])
            ->latest('end_date')
            ->orderByDesc('start_date');

        if (! auth()->user()?->canViewAllCommunityData()) {
            $query->whereIn('property_id', auth()->user()?->linkedPropertyIds() ?? []);
        }

        $search = trim($this->recordSearch);

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('status', 'like', "%{$search}%")
                    ->orWhereHas('property', function ($propertyQuery) use ($search): void {
                        $propertyQuery->where('property_number', 'like', "%{$search}%")
                            ->orWhere('street', 'like', "%{$search}%")
                            ->orWhere('section', 'like', "%{$search}%")
                            ->orWhereRaw("CONCAT(property_number, ' ', street) like ?", ["%{$search}%"])
                            ->orWhereRaw("CONCAT(property_number, ' - ', street) like ?", ["%{$search}%"]);
                    })
                    ->orWhereHas('occupant', function ($occupantQuery) use ($search): void {
                        $occupantQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('id_number', 'like', "%{$search}%")
                            ->orWhere('relationship', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($userQuery) use ($search): void {
                                $userQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    })
                    ->orWhereHas('resident', function ($residentQuery) use ($search): void {
                        $residentQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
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

    private function userOptions()
    {
        $search = trim($this->userSearch);

        if (mb_strlen($search) < 3 && $this->resident_id !== null) {
            return User::query()->whereKey($this->resident_id)->orderBy('name');
        }

        if (mb_strlen($search) < 3) {
            return User::query()->whereRaw('1 = 0');
        }

        if (auth()->user()?->canViewAllCommunityData()) {
            return User::query()
                ->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
                ->orderBy('name');
        }

        return User::query()
            ->whereKey(auth()->id())
            ->where(function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name');
    }

    private function authorizeLinkedProperty(int $propertyId): void
    {
        if (auth()->user()?->canViewAllCommunityData()) {
            return;
        }

        abort_unless((auth()->user()?->linkedPropertyIds() ?? collect())->contains($propertyId), 403);
    }

    private function authorizeLinkedUser(?int $userId): void
    {
        if ($userId === null || auth()->user()?->canViewAllCommunityData()) {
            return;
        }

        abort_unless($userId === auth()->id(), 403);
    }
}
