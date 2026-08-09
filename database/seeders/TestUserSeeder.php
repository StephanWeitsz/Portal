<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TestUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('TEST_USER_PASSWORD');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set TEST_USER_PASSWORD before seeding the test users.');
        }

        $this->call(RbacSeeder::class);

        $guard = config('rbac.guard', 'web');
        $hashedPassword = Hash::make($password);

        foreach (array_keys(config('rbac.roles', [])) as $roleName) {
            $role = Role::findOrCreate($roleName, $guard);

            $user = User::query()->updateOrCreate(
                ['email' => "{$roleName}@vrphoa.test"],
                [
                    'name' => str(config("rbac.roles.{$roleName}", $roleName))->append(' Test User')->toString(),
                    'password' => $hashedPassword,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$role]);
        }

        $residentRole = Role::findOrCreate('resident', $guard);

        foreach (range(1, 10) as $number) {
            $resident = User::query()->updateOrCreate(
                ['email' => sprintf('resident%02d@vrphoa.test', $number)],
                [
                    'name' => sprintf('Resident Test User %02d', $number),
                    'password' => $hashedPassword,
                    'email_verified_at' => now(),
                ],
            );

            $resident->syncRoles([$residentRole]);

            /*
            $property = Property::query()->updateOrCreate(
                ['property_number' => sprintf('VRP-T%03d', $number), 'street' => 'Test Estate Road'],
                ['section' => 'Test', 'status' => 'occupied'],
            );

            $household = Household::query()->updateOrCreate(
                ['household_name' => sprintf('VRP-T%03d Household', $number)],
                [
                    'property_id' => $property->id,
                    'payment_status' => 'current',
                    'primary_contact_id' => $resident->id,
                ],
            );

            $household->users()->syncWithoutDetaching([
                $resident->id => ['relationship' => 'resident', 'is_primary' => true],
            ]);

            $occupant = Occupant::query()->updateOrCreate(
                ['user_id' => $resident->id],
                [
                    'household_id' => $household->id,
                    'name' => $resident->name,
                    'email' => $resident->email,
                    'relationship' => 'resident',
                ],
            );

            Occupancy::query()->updateOrCreate(
                ['resident_id' => $resident->id, 'property_id' => $property->id],
                [
                    'occupant_id' => $occupant->id,
                    'start_date' => now()->startOfYear()->toDateString(),
                    'end_date' => null,
                    'status' => 'resident',
                ],
            );
            */
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
