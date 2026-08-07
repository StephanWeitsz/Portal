<?php

namespace Packages\Core\Policies;

use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

abstract class ModulePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return method_exists($user, 'hasRole') && $user->hasRole('super-admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'delete');
    }

    public function restore(User $user): bool
    {
        return $this->allows($user, 'restore');
    }

    public function forceDelete(User $user): bool
    {
        return $this->allows($user, 'force-delete');
    }

    public function approve(User $user): bool
    {
        return $this->allows($user, 'approve');
    }

    public function import(User $user): bool
    {
        return $this->allows($user, 'import');
    }

    public function export(User $user): bool
    {
        return $this->allows($user, 'export');
    }

    public function assign(User $user): bool
    {
        return $this->allows($user, 'assign');
    }

    protected function allows(User $user, string $action): bool
    {
        $permission = $this->moduleName().'.'.$action;

        try {
            return method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo($permission);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    protected function moduleName(): string
    {
        return Str::of(class_basename(static::class))
            ->beforeLast('Policy')
            ->kebab()
            ->replace('-', '_')
            ->toString();
    }
}
