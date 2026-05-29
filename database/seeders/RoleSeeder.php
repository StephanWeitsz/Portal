<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = config('rbac.guard', 'web');

        foreach (array_keys(config('rbac.roles', [])) as $role) {
            Role::findOrCreate($role, $guard);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
