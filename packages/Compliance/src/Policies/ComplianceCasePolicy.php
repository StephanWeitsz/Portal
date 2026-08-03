<?php

namespace Packages\Compliance\Policies;

use App\Models\User;
use Packages\Compliance\Models\ComplianceCase;

class ComplianceCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('compliance.view');
    }

    public function view(User $user, ComplianceCase $case): bool
    {
        return $user->can('compliance.update')
            || $user->can('compliance.approve')
            || ($user->can('compliance.view') && $user->id === $case->resident_id);
    }

    public function create(User $user): bool
    {
        return $user->can('compliance.create');
    }

    public function update(User $user, ComplianceCase $case): bool
    {
        return $user->can('compliance.update');
    }

    public function delete(User $user, ComplianceCase $case): bool
    {
        return $user->can('compliance.delete');
    }

    public function respond(User $user, ComplianceCase $case): bool
    {
        return $user->can('compliance.view') && $user->id === $case->resident_id;
    }

    public function uploadEvidence(User $user, ComplianceCase $case): bool
    {
        return $this->update($user, $case) || $this->respond($user, $case);
    }

    public function generateFine(User $user, ComplianceCase $case): bool
    {
        return $user->can('compliance.approve');
    }

    public function sendNotice(User $user, ComplianceCase $case): bool
    {
        return $user->can('compliance.update') || $user->can('compliance.approve');
    }
}
