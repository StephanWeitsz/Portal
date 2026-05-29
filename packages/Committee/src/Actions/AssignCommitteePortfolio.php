<?php

namespace Packages\Committee\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Packages\Committee\Models\CommitteeMemberProfile;

class AssignCommitteePortfolio
{
    public function handle(User $committeeMember, string $portfolio, User $assignedBy, ?string $notes = null): CommitteeMemberProfile
    {
        if (! method_exists($committeeMember, 'hasRole') || ! $committeeMember->hasRole('committee-member')) {
            throw ValidationException::withMessages([
                'user_id' => 'The selected user must have the committee-member role.',
            ]);
        }

        if (! array_key_exists($portfolio, config('rbac.committee_portfolios', []))) {
            throw ValidationException::withMessages([
                'portfolio' => 'The selected committee portfolio is invalid.',
            ]);
        }

        return DB::transaction(function () use ($committeeMember, $portfolio, $assignedBy, $notes): CommitteeMemberProfile {
            return CommitteeMemberProfile::updateOrCreate(
                ['user_id' => $committeeMember->id],
                [
                    'portfolio' => $portfolio,
                    'assigned_by' => $assignedBy->id,
                    'assigned_at' => now(),
                    'notes' => $notes,
                ],
            );
        });
    }
}
