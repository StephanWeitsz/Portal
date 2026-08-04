<?php

namespace Packages\Vehicles\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Packages\Occupancy\Models\Occupant;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Pending;

#[Title('Vehicle Tags')]
class ManageVehicleTags extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $make = '';

    public string $model = '';

    public string $color = '';

    public string $plateNumber = '';

    public ?int $occupantId = null;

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
            'state' => Pending::$name,
        ]);

        activity('vehicles')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->log('vehicle tag application submitted');

        $this->reset(['make', 'model', 'color', 'plateNumber', 'occupantId']);
        $this->selectedApplicationId = $application->id;
        $this->resetPage();

        session()->flash('status', 'Vehicle tag application submitted.');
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

        return $this->applicationQuery()
            ->with(['resident', 'household.property', 'occupant'])
            ->find($this->selectedApplicationId);
    }

    public function render(): View
    {
        return view('vehicles::livewire.pages.manage-vehicle-tags', [
            'applications' => $this->applicationQuery()->with(['resident', 'household.property', 'occupant'])->latest()->paginate(12),
            'selectedApplication' => $this->selectedApplication(),
            'occupants' => $this->occupantOptions(),
            'states' => [
                Pending::$name => 'Pending',
                \Packages\Vehicles\States\Approved::$name => 'Approved',
                \Packages\Vehicles\States\Rejected::$name => 'Rejected',
                \Packages\Vehicles\States\Collected::$name => 'Collected',
            ],
        ]);
    }


    private function occupantOptions()
    {
        return $this->occupantOptionQuery()
            ->with('household.property')
            ->orderBy('name')
            ->get();
    }

    private function authorizedOccupant(int $occupantId): Occupant
    {
        $occupant = $this->occupantOptionQuery()->find($occupantId);

        abort_unless($occupant instanceof Occupant && $occupant->household_id !== null, 403);

        return $occupant;
    }

    private function occupantOptionQuery()
    {
        $query = Occupant::query()->whereNotNull('household_id');

        if (auth()->user()?->can('vehicles.approve')) {
            return $query;
        }

        return $query->whereHas('household', function ($households): void {
            $households->where('primary_contact_id', auth()->id())
                ->orWhereHas('users', fn ($users) => $users->whereKey(auth()->id()))
                ->orWhereHas('occupants', fn ($occupants) => $occupants->where('user_id', auth()->id()));
        });
    }

    private function applicationQuery()
    {
        $query = VehicleTagApplication::query();

        $query->where('resident_id', auth()->id());

        if ($this->filter !== 'all') {
            $query->where('state', $this->filter);
        }

        return $query;
    }
}
