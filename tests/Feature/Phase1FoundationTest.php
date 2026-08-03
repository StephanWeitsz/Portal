<?php

use App\Models\NotificationPreference;
use App\Models\User;
use Livewire\Livewire;
use Packages\Households\DTOs\HouseholdsData;
use Packages\Households\Models\Household;
use Packages\Households\Services\HouseholdsService;
use Packages\Households\Livewire\Pages\HouseholdDirectory;
use Packages\Notifications\Livewire\Pages\NotificationPreferences;
use Packages\Properties\Livewire\Pages\PropertyDirectory;
use Packages\Properties\Models\Property;

it('maintains properties from the Livewire directory form', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(PropertyDirectory::class)
        ->set('property_number', 'ERF-101')
        ->set('street', 'Mountain View Drive')
        ->set('section', 'A')
        ->set('status', 'active')
        ->call('save')
        ->assertHasNoErrors();

    $property = Property::where('property_number', 'ERF-101')->firstOrFail();
    expect($property->street)->toBe('Mountain View Drive');

    Livewire::actingAs($user)
        ->test(PropertyDirectory::class)
        ->call('edit', $property->id)
        ->set('street', 'Valley View Drive')
        ->set('status', 'occupied')
        ->call('save')
        ->assertHasNoErrors();

    expect($property->fresh()->street)->toBe('Valley View Drive')
        ->and($property->fresh()->status)->toBe('occupied');

    Livewire::actingAs($user)
        ->test(PropertyDirectory::class)
        ->call('delete', $property->id);

    expect(Property::find($property->id))->toBeNull();
});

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

it('stores resident notification preferences from the Livewire preference form', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(NotificationPreferences::class)
        ->set('preferences.payments.email', false)
        ->set('preferences.payments.in_app', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(NotificationPreference::where([
        'user_id' => $user->id,
        'category' => 'payments',
        'channel' => 'email',
    ])->firstOrFail()->enabled)->toBeFalse()
        ->and(NotificationPreference::where([
            'user_id' => $user->id,
            'category' => 'payments',
            'channel' => 'in_app',
        ])->firstOrFail()->enabled)->toBeTrue();
});
