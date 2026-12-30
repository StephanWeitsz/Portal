<?php

namespace Packages\Vehicles\Policies;

use App\Models\User;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Approved;
use Packages\Vehicles\States\Collected;
use Packages\Vehicles\States\Pending;

class VehicleTagApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('vehicles.view');
    }

    public function view(User $user, VehicleTagApplication $application): bool
    {
        return $user->canViewAllCommunityData()
            || $user->id === $application->resident_id
            || $user->residentPropertyIds()->contains($application->household?->property_id);
    }

    public function create(User $user): bool
    {
        return $user->can('vehicles.create');
    }

    public function update(User $user, VehicleTagApplication $application): bool
    {
        return $application->state instanceof Pending
            && ($user->can('vehicles.approve') || ($user->can('vehicles.update') && $user->id === $application->resident_id));
    }

    public function approve(User $user, VehicleTagApplication $application): bool
    {
        return $user->can('vehicles.approve');
    }

    public function collect(User $user, VehicleTagApplication $application): bool
    {
        return $user->can('vehicles.approve');
    }

    public function downloadConfirmation(User $user, VehicleTagApplication $application): bool
    {
        return $this->view($user, $application)
            && ($application->state instanceof Approved || $application->state instanceof Collected);
    }

    public function delete(User $user, VehicleTagApplication $application): bool
    {
        return $application->state instanceof Pending
            && ($user->can('vehicles.delete') || ($user->can('vehicles.update') && $user->id === $application->resident_id));
    }
}
