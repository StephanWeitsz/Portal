<?php

namespace Packages\Rules\Policies;

use App\Models\User;
use Packages\Rules\Models\HoaRule;

class HoaRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('rules.view');
    }

    public function view(User $user, HoaRule $rule): bool
    {
        return $user->can('rules.view');
    }

    public function create(User $user): bool
    {
        return $user->can('rules.create');
    }

    public function update(User $user, HoaRule $rule): bool
    {
        return $user->can('rules.update');
    }

    public function delete(User $user, HoaRule $rule): bool
    {
        return $user->can('rules.delete');
    }

    public function approve(User $user, HoaRule $rule): bool
    {
        return $user->can('rules.approve');
    }

    public function print(User $user): bool
    {
        return $user->can('rules.view');
    }
}
