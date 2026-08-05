<?php

use App\Models\User;
use Livewire\Livewire;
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
