<?php

namespace Packages\Vehicles\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Packages\Vehicles\Jobs\GenerateVehicleTagConfirmationPdf;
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

    public string $filter = 'all';

    public ?int $selectedApplicationId = null;

    public string $rejectionReason = '';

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
        ]);

        $application = VehicleTagApplication::create([
            'resident_id' => auth()->id(),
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

        $this->reset(['make', 'model', 'color', 'plateNumber']);
        $this->selectedApplicationId = $application->id;
        $this->resetPage();

        session()->flash('status', 'Vehicle tag application submitted.');
    }

    public function selectApplication(int $applicationId): void
    {
        $application = VehicleTagApplication::query()->findOrFail($applicationId);
        $this->authorize('view', $application);

        $this->selectedApplicationId = $application->id;
        $this->rejectionReason = (string) $application->rejection_reason;
    }

    public function approve(): void
    {
        $application = $this->selectedApplication();
        abort_unless($application instanceof VehicleTagApplication, 404);
        $this->authorize('approve', $application);

        $application->state->transitionTo(Approved::class);
        $application->refresh();

        GenerateVehicleTagConfirmationPdf::dispatch($application->id);

        activity('vehicles')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->log('vehicle tag application approved');

        activity('approvals')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->log('vehicle tag application approved');

        session()->flash('status', 'Vehicle tag approved. Confirmation generation has been queued.');
    }

    public function reject(): void
    {
        $application = $this->selectedApplication();
        abort_unless($application instanceof VehicleTagApplication, 404);
        $this->authorize('approve', $application);

        $data = $this->validate([
            'rejectionReason' => ['required', 'string', 'max:1000'],
        ]);

        $application->rejection_reason = $data['rejectionReason'];
        $application->state->transitionTo(Rejected::class);
        $application->refresh();

        activity('vehicles')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->withProperties(['reason' => $application->rejection_reason])
            ->log('vehicle tag application rejected');

        activity('approvals')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->withProperties(['reason' => $application->rejection_reason])
            ->log('vehicle tag application rejected');

        session()->flash('status', 'Vehicle tag rejected.');
    }

    public function markCollected(): void
    {
        $application = $this->selectedApplication();
        abort_unless($application instanceof VehicleTagApplication, 404);
        $this->authorize('collect', $application);

        $application->state->transitionTo(Collected::class);
        $application->refresh();

        activity('vehicles')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->log('vehicle tag collected');

        activity('approvals')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->log('vehicle tag collected');

        session()->flash('status', 'Vehicle tag marked as collected.');
    }

    public function selectedApplication(): ?VehicleTagApplication
    {
        if ($this->selectedApplicationId === null) {
            return null;
        }

        return $this->applicationQuery()
            ->with(['resident', 'approver', 'rejecter', 'collector', 'activitiesAsSubject.causer'])
            ->find($this->selectedApplicationId);
    }

    public function render(): View
    {
        return view('vehicles::livewire.pages.manage-vehicle-tags', [
            'applications' => $this->applicationQuery()->with('resident')->latest()->paginate(12),
            'selectedApplication' => $this->selectedApplication(),
            'states' => [
                Pending::$name => 'Pending',
                Approved::$name => 'Approved',
                Rejected::$name => 'Rejected',
                Collected::$name => 'Collected',
            ],
        ]);
    }

    private function applicationQuery()
    {
        $query = VehicleTagApplication::query();

        if (! auth()->user()->can('vehicles.approve')) {
            $query->where('resident_id', auth()->id());
        }

        if ($this->filter !== 'all') {
            $query->where('state', $this->filter);
        }

        return $query;
    }
}
