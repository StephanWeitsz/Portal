<?php

namespace Packages\Vehicles\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Packages\Occupancy\Models\Occupant;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Approved;
use Packages\Vehicles\States\Collected;
use Packages\Vehicles\States\Pending;
use Packages\Vehicles\States\Rejected;

#[Title('Vehicle Tags')]
class ManageVehicleTags extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $make = '';

    public string $model = '';

    public string $color = '';

    public string $plateNumber = '';

    public string $applicationReason = 'new';

    public string $otherReason = '';

    public string $replacedPlateNumber = '';

    public ?int $occupantId = null;

    public string $residentSearch = '';

    public string $filter = 'all';

    public ?int $selectedApplicationId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', VehicleTagApplication::class);
        $this->selectedApplicationId = request()->integer('tag') ?: null;
    }

    public function submit(): void
    {
        $this->authorize('create', VehicleTagApplication::class);

        $data = $this->validate([
            'make' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:120'],
            'color' => ['required', 'string', 'max:80'],
            'plateNumber' => ['required', 'string', 'max:32'],
            'applicationReason' => ['required', 'string', Rule::in(array_keys($this->applicationReasons()))],
            'otherReason' => ['nullable', 'required_if:applicationReason,other', 'string', 'max:255'],
            'replacedPlateNumber' => ['nullable', 'required_if:applicationReason,replaced_car', 'string', 'max:32'],
            'occupantId' => ['required', 'integer', 'exists:occupants,id'],
        ]);

        $occupant = $this->authorizedOccupant((int) $data['occupantId']);

        $application = VehicleTagApplication::create([
            'resident_id' => auth()->id(),
            'household_id' => $occupant->household_id,
            'occupant_id' => $occupant->id,
            'make' => $data['make'],
            'model' => $data['model'],
            'color' => $data['color'],
            'plate_number' => str($data['plateNumber'])->upper()->replace(' ', '')->toString(),
            'application_reason' => $data['applicationReason'],
            'other_reason' => $data['otherReason'] ?? null,
            'replaced_plate_number' => filled($data['replacedPlateNumber'] ?? null)
                ? str($data['replacedPlateNumber'])->upper()->replace(' ', '')->toString()
                : null,
            'state' => Pending::$name,
        ]);

        activity('vehicles')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->log('vehicle tag application submitted');

        $this->reset(['make', 'model', 'color', 'plateNumber', 'applicationReason', 'otherReason', 'replacedPlateNumber', 'occupantId']);
        $this->residentSearch = '';
        $this->applicationReason = 'new';
        $this->selectedApplicationId = $application->id;
        $this->resetPage();

        session()->flash('status', 'Vehicle tag application submitted.');
    }

    public function updatedResidentSearch(): void
    {
        $this->occupantId = null;
    }

    public function selectResident(int $occupantId): void
    {
        $occupant = $this->occupantScopeQuery()
            ->with('household.property')
            ->findOrFail($occupantId);

        $this->occupantId = $occupant->id;
        $this->residentSearch = $this->residentOptionLabel($occupant);
    }

    public function clearResident(): void
    {
        $this->occupantId = null;
        $this->residentSearch = '';
    }

    public function selectApplication(int $applicationId): void
    {
        $application = VehicleTagApplication::query()->findOrFail($applicationId);
        $this->authorize('view', $application);

        $this->selectedApplicationId = $application->id;
    }

    public function selectedApplication(): ?VehicleTagApplication
    {
        if ($this->selectedApplicationId === null) {
            return null;
        }

        return $this->visibleApplicationQuery()
            ->with(['resident', 'household.property', 'occupant'])
            ->find($this->selectedApplicationId);
    }

    public function render(): View
    {
        return view('vehicles::livewire.pages.manage-vehicle-tags', [
            'applications' => $this->applicationQuery()->with(['resident', 'household.property', 'occupant'])->latest()->paginate(12),
            'selectedApplication' => $this->selectedApplication(),
            'occupants' => $this->occupantOptions(),
            'applicationReasons' => $this->applicationReasons(),
            'states' => [
                Pending::$name => 'Pending',
                Approved::$name => 'Approved',
                Rejected::$name => 'Rejected',
                Collected::$name => 'Collected',
            ],
        ]);
    }

    private function occupantOptions()
    {
        return $this->occupantOptionQuery()
            ->with('household.property')
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    private function authorizedOccupant(int $occupantId): Occupant
    {
        $occupant = $this->occupantScopeQuery()->find($occupantId);

        abort_unless($occupant instanceof Occupant && $occupant->household_id !== null, 403);

        return $occupant;
    }

    private function occupantOptionQuery()
    {
        $search = trim($this->residentSearch);
        $query = $this->occupantScopeQuery();

        if (mb_strlen($search) < 3 && $this->occupantId !== null) {
            return $query->whereKey($this->occupantId);
        }

        if (mb_strlen($search) < 3) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($query) use ($search): void {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhereHas('user', function ($users) use ($search): void {
                    $users->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
                ->orWhereHas('household.property', function ($properties) use ($search): void {
                    $properties->where('property_number', 'like', "%{$search}%")
                        ->orWhere('street', 'like', "%{$search}%");
                });
        });
    }

    private function occupantScopeQuery()
    {
        $query = Occupant::query()
            ->whereNotNull('household_id')
            ->whereHas('occupancies', function ($occupancies): void {
                $occupancies->whereNull('end_date');
            });

        if (! auth()->user()?->canViewAllCommunityData()) {
            $query->whereHas('household', function ($households): void {
                $households->whereIn('property_id', auth()->user()?->linkedPropertyIds() ?? []);
            });
        }

        return $query;
    }

    private function applicationQuery()
    {
        $query = $this->visibleApplicationQuery();

        if ($this->filter !== 'all') {
            $query->where('state', $this->filter);
        }

        return $query;
    }

    private function visibleApplicationQuery()
    {
        $query = VehicleTagApplication::query();

        if (! auth()->user()?->canViewAllCommunityData()) {
            $query->whereHas('household', function ($households): void {
                $households->whereIn('property_id', auth()->user()?->linkedPropertyIds() ?? []);
            });
        }

        return $query;
    }

    private function applicationReasons(): array
    {
        return [
            'new' => 'New',
            'replacement_window' => 'Replacement window',
            'replaced_car' => 'Replaced the car',
            'other' => 'Other',
        ];
    }

    private function residentOptionLabel(Occupant $occupant): string
    {
        $property = $occupant->household?->property;
        $propertyLabel = $property ? " - {$property->property_number} {$property->street}" : '';

        return $occupant->displayName().$propertyLabel;
    }
}
