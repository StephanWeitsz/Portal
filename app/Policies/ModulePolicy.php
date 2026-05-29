<?php

namespace App\Policies;

use App\Models\User;

abstract class ModulePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return method_exists($user, 'hasRole') && $user->hasRole('super-admin') ? true : null;
    }
}