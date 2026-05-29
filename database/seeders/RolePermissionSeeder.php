<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $guard = config('rbac.guard', 'web');
        $allPermissions = config('rbac.permissions', []);

        foreach (config('rbac.role_permissions', []) as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, $guard);

            $role->syncPermissions(in_array('*', $permissions, true) ? $allPermissions : $permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
