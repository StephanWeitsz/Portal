<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class InitialAdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('INITIAL_ADMIN_PASSWORD');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set INITIAL_ADMIN_PASSWORD before seeding the initial admin user.');
        }

        $this->call(RbacSeeder::class);

        $guard = config('rbac.guard', 'web');
        $role = Role::findOrCreate('super-admin', $guard);

        $admin = User::query()->updateOrCreate(
            ['email' => env('INITIAL_ADMIN_EMAIL', 'admin@vrphoa.test')],
            [
                'name' => env('INITIAL_ADMIN_NAME', 'Initial Admin'),
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'access_status' => 'approved',
            ],
        );

        $admin->syncRoles([$role]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
