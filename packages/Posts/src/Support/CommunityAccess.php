<?php

namespace Packages\Posts\Support;

use App\Models\User;

class CommunityAccess
{
    public static function canModerate(User $user): bool
    {
        return self::hasRole($user, ['admin', 'committee']) || self::hasPermission($user, 'community.moderate');
    }

    public static function canPostCommitteeContent(User $user): bool
    {
        return self::hasRole($user, ['admin', 'committee']) || self::hasPermission($user, 'community.post');
    }

    private static function hasRole(User $user, array $roles): bool
    {
        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole($roles)) {
            return true;
        }

        if (method_exists($user, 'hasRole')) {
            foreach ($roles as $role) {
                if ($user->hasRole($role)) {
                    return true;
                }
            }
        }

        return in_array(strtolower((string) ($user->role ?? '')), $roles, true);
    }

    private static function hasPermission(User $user, string $permission): bool
    {
        return method_exists($user, 'can') && $user->can($permission);
    }
}
