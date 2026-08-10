<?php

namespace Packages\Vehicles\Livewire\Admin;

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

#[Title('Vehicle Approvals')]
class ManageVehicleApprovals extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $filter = 'pending';

    public string $search = '';

    public ?int $selectedApplicationId = null;

    public string $rejectionReason = '';

    public string $tagNumber = '';

    public float|string|null $tagFeeAmount = null;

    public function mount(): void
    {
        $this->authorize('viewAny', VehicleTagApplication::class);
        abort_unless(auth()->user()?->can('vehicles.approve'), 403);
        $this->selectedApplicationId = request()->integer('tag') ?: null;
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function selectApplication(int $applicationId): void
    {
        $application = VehicleTagApplication::query()->findOrFail($applicationId);
        $this->authorize('view', $application);
        abort_unless(auth()->user()?->can('vehicles.approve'), 403);

        $this->selectedApplicationId = $application->id;
        $this->rejectionReason = (string) $application->rejection_reason;
        $this->tagNumber = (string) $application->tag_number;
        $this->tagFeeAmount = $application->tag_fee_amount;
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

        $data = $this->validate([
            'tagNumber' => ['required', 'string', 'max:120'],
            'tagFeeAmount' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ]);

        $application->forceFill([
            'tag_number' => $data['tagNumber'],
            'tag_fee_amount' => $data['tagFeeAmount'] ?? null,
            'fee_received_at' => now(),
        ])->save();

        $application->state->transitionTo(Collected::class);
        $application->refresh();

        activity('vehicles')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->withProperties(['tag_number' => $application->tag_number, 'tag_fee_amount' => $application->tag_fee_amount])
            ->log('vehicle tag collected');

        activity('approvals')
            ->causedBy(auth()->user())
            ->performedOn($application)
            ->withProperties(['tag_number' => $application->tag_number, 'tag_fee_amount' => $application->tag_fee_amount])
            ->log('vehicle tag collected');

        session()->flash('status', 'Vehicle tag marked as complete.');
    }

    public function selectedApplication(): ?VehicleTagApplication
    {
        if ($this->selectedApplicationId === null) {
            return null;
        }

        return VehicleTagApplication::query()
            ->with(['resident', 'household.property', 'occupant', 'approver', 'rejecter', 'collector', 'activitiesAsSubject.causer'])
            ->find($this->selectedApplicationId);
    }

    public function render(): View
    {
        return view('vehicles::livewire.admin.manage-vehicle-approvals', [
            'applications' => $this->applicationQuery()->with(['resident', 'household.property', 'occupant'])->latest()->paginate(12),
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

        if ($this->filter !== 'all') {
            $query->where('state', $this->filter);
        }

        $search = trim($this->search);

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('replaced_plate_number', 'like', "%{$search}%")
                    ->orWhere('tag_number', 'like', "%{$search}%")
                    ->orWhereHas('occupant', function ($occupantQuery) use ($search): void {
                        $occupantQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($userQuery) use ($search): void {
                                $userQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    })
                    ->orWhereHas('resident', function ($residentQuery) use ($search): void {
                        $residentQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('household', function ($householdQuery) use ($search): void {
                        $householdQuery->where('household_name', 'like', "%{$search}%")
                            ->orWhereHas('property', function ($propertyQuery) use ($search): void {
                                $propertyQuery->where('property_number', 'like', "%{$search}%")
                                    ->orWhere('street', 'like', "%{$search}%")
                                    ->orWhere('section', 'like', "%{$search}%")
                                    ->orWhereRaw("CONCAT(property_number, ' ', street) like ?", ["%{$search}%"])
                                    ->orWhereRaw("CONCAT(property_number, ' - ', street) like ?", ["%{$search}%"]);
                            });
                    });
            });
        }

        return $query;
    }
}
