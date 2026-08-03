<?php

namespace Packages\Posts\Policies;

use Packages\Posts\Models\CommunityPostReport;
use App\Models\User;
use Packages\Posts\Support\CommunityAccess;

class CommunityPostReportPolicy
{
    public function viewAny(User $user): bool
    {
        return CommunityAccess::canModerate($user);
    }

    public function resolve(User $user, CommunityPostReport $report): bool
    {
        return CommunityAccess::canModerate($user);
    }
}
