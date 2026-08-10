<?php

use App\Models\User;
use Livewire\Livewire;
use Packages\Occupancy\Livewire\Pages\OccupancyDirectory;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function occupancySearchUserWithPermissions(array $permissions): User
{
    $user = User::factory()->create();
    $role = Role::findOrCreate('occupancy-search-test-'.str()->random(8), 'web');

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->syncPermissions($permissions);
    $user->assignRole($role);

    return $user;
}

it('filters resident records by the directory search field', function (): void {
    $staff = occupancySearchUserWithPermissions(['occupancy.view', 'occupancy.approve']);

    $firstProperty = Property::create([
        'property_number' => '8',
        'street' => 'Crake Place',
        'section' => 'WA',
        'status' => 'active',
    ]);
    $secondProperty = Property::create([
        'property_number' => 'VRP-902',
        'street' => 'Cedar Road',
        'section' => 'CR',
        'status' => 'active',
    ]);

    $firstOccupant = Occupant::create([
        'name' => 'Amelia Searchable',
        'email' => 'amelia@example.test',
        'phone' => '0821234567',
    ]);
    $secondOccupant = Occupant::create([
        'name' => 'Brian Hidden',
        'email' => 'brian@example.test',
    ]);

    Occupancy::create([
        'occupant_id' => $firstOccupant->id,
        'property_id' => $firstProperty->id,
        'start_date' => now()->subMonth()->toDateString(),
        'status' => 'resident',
    ]);
    Occupancy::create([
        'occupant_id' => $secondOccupant->id,
        'property_id' => $secondProperty->id,
        'start_date' => now()->subMonth()->toDateString(),
        'status' => 'tenant',
    ]);

    Livewire::actingAs($staff)
        ->test(OccupancyDirectory::class)
        ->set('recordSearch', '8 - Crake Place')
        ->assertSee('Amelia Searchable')
        ->assertSee('8 - Crake Place')
        ->assertDontSee('Brian Hidden')
        ->assertDontSee('VRP-902');
});
