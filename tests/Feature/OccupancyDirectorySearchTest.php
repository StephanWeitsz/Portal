<?php

use App\Models\User;
use Livewire\Livewire;
use Packages\Households\Models\Household;
use Packages\Occupancy\Livewire\Pages\OccupancyDirectory;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Ownerships\Models\Ownership;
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

it('shows the failed owner check on the same resident and saves once ownership is linked', function () {
    $agent = occupancySearchUserWithPermissions(['occupancy.view']);
    $agent->assignRole(Role::findOrCreate('managing-agent'));
    $user = User::factory()->create();
    $property = Property::create(['property_number' => '17', 'street' => 'Review Road', 'status' => 'active']);
    $household = Household::create(['property_id' => $property->id, 'household_name' => 'Review household']);
    $person = Occupant::create(['household_id' => $household->id, 'user_id' => $user->id, 'name' => 'Owner Example']);
    $record = Occupancy::create(['occupant_id' => $person->id, 'property_id' => $property->id, 'status' => 'owner', 'start_date' => today()]);
    $url = route('admin.occupancy.classify', $record->id);
    $data = ['role' => 'resident_owner', 'verified' => 'on', 'recordSearch' => 'Review Road'];

    $this->actingAs($agent)->post($url, $data)
        ->assertRedirect(route('admin.occupancy.index').'#resident-'.$record->id)
        ->assertSessionHas('roleReview.occupancy', $record->id);
    $this->get(route('admin.occupancy.index'))->assertOk()
        ->assertSee('Role not saved')
        ->assertSee('No current ownership record links this account to this property.')
        ->assertSee('value="resident_owner" selected', false)
        ->assertSee('name="recordSearch" value="Review Road"', false);
    expect($record->fresh()->household_role)->toBeNull();

    Ownership::create(['property_id' => $property->id, 'owner_id' => $user->id, 'start_date' => today()]);
    $this->post($url, $data)->assertSessionHasNoErrors();
    $this->get(route('admin.occupancy.index'))->assertOk()
        ->assertSee('Household role verified.')->assertSee('Resident Owner')->assertDontSee('Role not saved');
    expect($record->fresh()->household_role)->toBe('resident_owner');
});
