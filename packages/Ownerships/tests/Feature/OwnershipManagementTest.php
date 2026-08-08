<?php

use App\Models\User;
use Livewire\Livewire;
use Packages\Households\Models\Household;
use Packages\Ownerships\DTOs\OwnershipsData;
use Packages\Ownerships\Livewire\Pages\OwnershipDirectory;
use Packages\Ownerships\Models\Ownership;
use Packages\Ownerships\Services\OwnershipsService;
use Packages\Properties\Models\Property;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function ownershipUserWithPermissions(array $permissions): User
{
    $user = User::factory()->create();
    $role = Role::findOrCreate('ownership-test-'.str()->random(8), 'web');

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->syncPermissions($permissions);
    $user->assignRole($role);

    return $user;
}

it('keeps owner household membership in the ownership service', function (): void {
    $owner = User::factory()->create(['name' => 'Property Owner']);
    $property = Property::create([
        'property_number' => 'OWN-101',
        'street' => 'Owner Road',
        'status' => 'active',
    ]);

    $result = app(OwnershipsService::class)->create(new OwnershipsData(
        owner_id: $owner->id,
        property_id: $property->id,
        start_date: now()->subMonth()->toDateString(),
        ownership_percentage: 100,
    ));

    /** @var Ownership $ownership */
    $ownership = $result->data;
    $household = Household::query()->where('property_id', $property->id)->firstOrFail();

    expect($household->primary_contact_id)->toBe($owner->id)
        ->and($household->users()->whereKey($owner->id)->first()->pivot->relationship)->toBe('owner')
        ->and($household->users()->whereKey($owner->id)->first()->pivot->is_primary)->toBe(1);

    app(OwnershipsService::class)->end($ownership);

    $household->refresh();

    expect($household->primary_contact_id)->toBeNull()
        ->and($household->users()->whereKey($owner->id)->exists())->toBeFalse();
});

it('limits scoped ownership form activity to the logged in owners linked property', function (): void {
    $owner = ownershipUserWithPermissions(['ownerships.view', 'ownerships.create']);
    $otherOwner = User::factory()->create(['name' => 'Other Owner']);
    $ownProperty = Property::create([
        'property_number' => 'OWN-201',
        'street' => 'Own Lane',
        'status' => 'owned',
    ]);
    $otherProperty = Property::create([
        'property_number' => 'OWN-202',
        'street' => 'Other Lane',
        'status' => 'owned',
    ]);

    Ownership::create([
        'owner_id' => $owner->id,
        'property_id' => $ownProperty->id,
        'start_date' => now()->subYear()->toDateString(),
        'ownership_percentage' => 100,
    ]);
    Ownership::create([
        'owner_id' => $otherOwner->id,
        'property_id' => $otherProperty->id,
        'start_date' => now()->subYear()->toDateString(),
        'ownership_percentage' => 100,
    ]);

    Livewire::actingAs($owner)
        ->test(OwnershipDirectory::class)
        ->assertSee('Own Lane')
        ->assertDontSee('Other Lane')
        ->assertSet('owner_id', $owner->id)
        ->assertSet('property_id', $ownProperty->id)
        ->set('owner_id', $otherOwner->id)
        ->set('property_id', $otherProperty->id)
        ->set('start_date', now()->toDateString())
        ->set('ownership_percentage', 100)
        ->call('save')
        ->assertForbidden();
});
