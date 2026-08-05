<?php

use App\Models\User;
use Livewire\Livewire;
use Packages\Households\DTOs\HouseholdsData;
use Packages\Households\Livewire\Pages\HouseholdDirectory;
use Packages\Households\Models\Household;
use Packages\Households\Services\HouseholdsService;
use Packages\Properties\Models\Property;

it('persists household property links and member pivot details through the service', function () {
    $property = Property::create([
        'property_number' => 'ERF-202',
        'street' => 'Oak Lane',
        'section' => 'B',
        'status' => 'active',
    ]);
    $primary = User::factory()->create(['name' => 'Primary Resident']);
    $secondary = User::factory()->create(['name' => 'Secondary Resident']);

    $result = app(HouseholdsService::class)->create(new HouseholdsData(
        property_id: $property->id,
        household_name: 'Oak Household',
        payment_status: 'current',
        primary_contact_id: $primary->id,
        members: [
            ['user_id' => $secondary->id, 'relationship' => 'tenant', 'is_primary' => false],
        ],
    ));

    /** @var Household $household */
    $household = $result->data;

    expect($household->property_id)->toBe($property->id)
        ->and($household->users()->whereKey($primary->id)->exists())->toBeTrue()
        ->and($household->users()->whereKey($secondary->id)->first()->pivot->relationship)->toBe('tenant');
});

it('maintains households from the Livewire directory form', function () {
    $user = User::factory()->create();
    $resident = User::factory()->create(['name' => 'Resident Member']);
    $property = Property::create([
        'property_number' => 'ERF-303',
        'street' => 'River Road',
        'section' => 'C',
        'status' => 'active',
    ]);

    Livewire::actingAs($user)
        ->test(HouseholdDirectory::class)
        ->set('property_id', $property->id)
        ->set('household_name', 'River Household')
        ->set('payment_status', 'pending')
        ->set('primary_contact_id', $resident->id)
        ->set('members', [
            ['user_id' => $resident->id, 'relationship' => 'owner', 'is_primary' => true],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $household = Household::where('household_name', 'River Household')->firstOrFail();

    expect($household->property_id)->toBe($property->id)
        ->and($household->primary_contact_id)->toBe($resident->id)
        ->and($household->users()->whereKey($resident->id)->first()->pivot->is_primary)->toBe(1);
});
