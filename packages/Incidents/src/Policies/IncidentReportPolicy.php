<?php

namespace Packages\Incidents\Policies;

use App\Models\User;
use Packages\Incidents\Models\IncidentReport;
use Packages\Incidents\States\Closed;

class IncidentReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('incidents.view');
    }

    public function view(User $user, IncidentReport $incident): bool
    {
        return $this->manage($user)
            || ($user->can('incidents.view') && $user->id === $incident->reported_by_id);
    }

    public function create(User $user): bool
    {
        return $user->can('incidents.create');
    }

    public function update(User $user, IncidentReport $incident): bool
    {
        if ($incident->state instanceof Closed) {
            return $user->can('incidents.close');
        }

        return $this->manage($user);
    }

    public function assign(User $user, IncidentReport $incident): bool
    {
        return $user->can('incidents.assign');
    }

    public function close(User $user, IncidentReport $incident): bool
    {
        return $user->can('incidents.close');
    }

    public function delete(User $user, IncidentReport $incident): bool
    {
        return $user->can('incidents.delete');
    }

    public function export(User $user): bool
    {
        return $this->manage($user);
    }

    private function manage(User $user): bool
    {
        return $user->can('incidents.assign') || $user->can('incidents.close') || $user->can('incidents.delete');
    }
}
