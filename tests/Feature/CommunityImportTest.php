<?php

use App\Livewire\CommunityImport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findOrCreate('hoa-admin', 'web'));
});

it('imports households from an uploaded CSV', function (): void {
    $property = Property::create(['property_number' => '8', 'street' => 'Crake Place', 'status' => 'active']);
    $file = UploadedFile::fake()->createWithContent('households.csv', "property_id,household_name,payment_status\n{$property->id},Test Household,current\n");

    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'households'])
        ->set('file', $file)->call('runImport')->assertHasNoErrors()
        ->assertSet('successful', true)->assertSee('Imported 1 households.');

    expect(Household::where('property_id', $property->id)->where('household_name', 'Test Household')->exists())->toBeTrue();
});

it('rejects incorrect household column order before importing', function (): void {
    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'households'])
        ->set('file', UploadedFile::fake()->createWithContent('bad.csv', "household_name,property_id,payment_status\nTest,1,current\n"))
        ->call('runImport')->assertHasErrors('file');

    expect(Household::count())->toBe(0);
});

it('shows command failures for resident and vehicle uploads', function (string $type, string $csv): void {
    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => $type])
        ->set('file', UploadedFile::fake()->createWithContent('records.csv', $csv))
        ->call('runImport')->assertHasNoErrors()->assertSet('successful', false)->assertSee('Property not found');
})->with([
    ['residents', "property_number,street,occupant_name\n999,Crake,Test Resident\n"],
    ['vehicles', "property_number,street,plate_number,occupant_name\n999,Crake,ABC123,Test Resident\n"],
]);

it('blocks residents from bulk imports', function (): void {
    Livewire::actingAs(User::factory()->create())->test(CommunityImport::class, ['type' => 'households'])->assertForbidden();
});

it('checks authorization again when running an import', function (): void {
    $component = Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'households']);
    $this->admin->removeRole('hoa-admin');
    $component->call('runImport')->assertForbidden();
});

it('previews resident uploads without saving records', function (): void {
    $property = Property::create(['property_number' => '8', 'street' => 'Crake Place', 'status' => 'active']);
    Household::create(['property_id' => $property->id, 'household_name' => 'Test Household', 'payment_status' => 'current']);
    $csv = "property_number,street,occupant_name\n8,Crake,Test Resident\n";

    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'residents'])
        ->set('file', UploadedFile::fake()->createWithContent('residents.csv', $csv))
        ->set('dryRun', true)->call('runImport')->assertHasNoErrors()
        ->assertSet('successful', true)->assertSee('Would import occupancy');

    expect(Occupant::count())->toBe(0);
    expect(Occupancy::count())->toBe(0);
});

it('shows imports on the admin pages linked from the sidebar', function (string $type): void {
    $this->actingAs($this->admin)->get(route("admin.{$type}.index"))
        ->assertOk()->assertSeeLivewire(CommunityImport::class)->assertSee("Import {$type}");
})->with(['properties', 'households']);

it('imports properties from an uploaded CSV', function (): void {
    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'properties'])
        ->set('file', UploadedFile::fake()->createWithContent('properties.csv', "property_number,street,section,status\n8,Crake Place,A,active\n"))
        ->call('runImport')->assertHasNoErrors()->assertSet('successful', true)->assertSee('Imported 1 properties.');

    expect(Property::where('property_number', '8')->where('street', 'Crake Place')->exists())->toBeTrue();
});
