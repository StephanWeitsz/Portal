<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Packages\Households\Models\Household;
use Packages\Occupancy\Livewire\Pages\OccupancyDirectory;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;
use Packages\Vehicles\Jobs\GenerateVehicleTagConfirmationPdf;
use Packages\Vehicles\Livewire\Admin\ManageVehicleApprovals;
use Packages\Vehicles\Livewire\Pages\ManageVehicleTags;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\Notifications\VehicleTagApplicationApproved;
use Packages\Vehicles\States\Approved;
use Packages\Vehicles\States\Collected;
use Packages\Vehicles\States\Pending;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function vehicleUserWithPermissions(array $permissions): User
{
    $user = User::factory()->create();
    $role = Role::findOrCreate('vehicle-test-'.str()->random(8), 'web');

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->syncPermissions($permissions);
    $user->assignRole($role);

    return $user;
}

it('lets staff create occupancy records that expose linked households to residents', function (): void {
    $staff = vehicleUserWithPermissions(['occupancy.view', 'occupancy.create', 'occupancy.update', 'occupancy.delete', 'occupancy.approve']);
    $resident = vehicleUserWithPermissions(['vehicles.view', 'vehicles.create']);
    $property = Property::create([
        'property_number' => 'VRP-202',
        'street' => 'Mountain Road',
        'status' => 'active',
    ]);
    $household = Household::create([
        'property_id' => $property->id,
        'household_name' => 'VRP-202 Household',
        'payment_status' => 'current',
        'primary_contact_id' => null,
    ]);

    Livewire::actingAs($staff)
        ->test(OccupancyDirectory::class)
        ->set('resident_id', $resident->id)
        ->set('occupant_name', $resident->name)
        ->set('property_id', $property->id)
        ->set('status', 'resident')
        ->set('start_date', now()->subDay()->toDateString())
        ->call('save')
        ->assertHasNoErrors();

    $occupant = Occupant::query()->where('user_id', $resident->id)->firstOrFail();

    expect(Occupancy::query()->where('occupant_id', $occupant->id)->where('property_id', $property->id)->exists())->toBeTrue();

    Livewire::actingAs($resident)
        ->test(ManageVehicleTags::class)
        ->set('occupantId', $occupant->id)
        ->set('make', 'Honda')
        ->set('model', 'Jazz')
        ->set('color', 'Blue')
        ->set('plateNumber', 'GP 987654')
        ->call('submit')
        ->assertHasNoErrors();

    expect(VehicleTagApplication::firstOrFail()->household_id)->toBe($household->id)
        ->and(VehicleTagApplication::firstOrFail()->occupant_id)->toBe($occupant->id);
});

it('lets residents submit and admins approve vehicle tag applications', function (): void {
    Storage::fake('local');
    Notification::fake();

    $resident = vehicleUserWithPermissions(['vehicles.view', 'vehicles.create', 'vehicles.update']);
    $admin = vehicleUserWithPermissions(['vehicles.view', 'vehicles.approve']);
    $property = Property::create([
        'property_number' => 'VRP-101',
        'street' => 'Valley Road',
        'status' => 'occupied',
    ]);
    $household = Household::create([
        'property_id' => $property->id,
        'household_name' => 'VRP-101 Household',
        'payment_status' => 'current',
        'primary_contact_id' => null,
    ]);
    $occupant = Occupant::create([
        'household_id' => $household->id,
        'user_id' => $resident->id,
        'name' => $resident->name,
    ]);
    Occupancy::create([
        'occupant_id' => $occupant->id,
        'resident_id' => $resident->id,
        'property_id' => $property->id,
        'start_date' => now()->subMonth()->toDateString(),
        'end_date' => null,
        'status' => 'resident',
    ]);

    $this->actingAs($resident)
        ->get(route('vehicles.index'))
        ->assertOk();

    Livewire::actingAs($resident)
        ->test(ManageVehicleTags::class)
        ->set('occupantId', $occupant->id)
        ->set('make', 'Toyota')
        ->set('model', 'Corolla')
        ->set('color', 'White')
        ->set('plateNumber', 'CA 123456')
        ->set('applicationReason', 'replaced_car')
        ->set('replacedPlateNumber', 'CA 654321')
        ->call('submit')
        ->assertHasNoErrors();

    $application = VehicleTagApplication::firstOrFail();

    expect($application->household_id)->toBe($household->id)
        ->and($application->occupant_id)->toBe($occupant->id)
        ->and($application->household->property_id)->toBe($property->id)
        ->and($application->plate_number)->toBe('CA123456')
        ->and($application->application_reason)->toBe('replaced_car')
        ->and($application->replaced_plate_number)->toBe('CA654321')
        ->and($application->state)->toBeInstanceOf(Pending::class);

    $this->actingAs($admin)
        ->get(route('admin.vehicles.index'))
        ->assertOk();

    Livewire::actingAs($admin)
        ->test(ManageVehicleApprovals::class)
        ->set('selectedApplicationId', $application->id)
        ->call('approve')
        ->assertHasNoErrors();

    $application->refresh();

    expect($application->state)->toBeInstanceOf(Approved::class)
        ->and($application->approved_by_id)->toBe($admin->id)
        ->and($application->approved_at)->not->toBeNull();

    app(GenerateVehicleTagConfirmationPdf::class, ['applicationId' => $application->id])->handle();
    $application->refresh();

    Storage::disk($application->confirmation_disk)->assertExists($application->confirmation_path);
    expect($application->qr_code_payload)->not->toBeNull();
    Notification::assertSentTo($resident, VehicleTagApplicationApproved::class);

    Livewire::actingAs($admin)
        ->test(ManageVehicleApprovals::class)
        ->set('selectedApplicationId', $application->id)
        ->set('tagNumber', 'TAG-101')
        ->set('tagFeeAmount', '250.00')
        ->call('markCollected')
        ->assertHasNoErrors();

    $application->refresh();

    expect($application->state)->toBeInstanceOf(Collected::class)
        ->and($application->collected_by_id)->toBe($admin->id)
        ->and($application->tag_number)->toBe('TAG-101')
        ->and($application->fee_received_at)->not->toBeNull()
        ->and($application->collected_at)->not->toBeNull();
});

it('filters vehicle approvals by registration tag property and occupant', function (): void {
    $admin = vehicleUserWithPermissions(['vehicles.view', 'vehicles.approve']);
    $resident = vehicleUserWithPermissions(['vehicles.view']);
    $property = Property::create([
        'property_number' => '8',
        'street' => 'Crake Place',
        'status' => 'occupied',
    ]);
    $household = Household::create([
        'property_id' => $property->id,
        'household_name' => '8 Crake Household',
        'payment_status' => 'current',
    ]);
    $occupant = Occupant::create([
        'household_id' => $household->id,
        'user_id' => $resident->id,
        'name' => 'Amelia Vehicle',
        'email' => 'amelia.vehicle@example.test',
    ]);

    $match = VehicleTagApplication::create([
        'resident_id' => $resident->id,
        'household_id' => $household->id,
        'occupant_id' => $occupant->id,
        'make' => 'Toyota',
        'model' => 'Corolla',
        'color' => 'White',
        'plate_number' => 'CA123456',
        'state' => Pending::$name,
        'tag_number' => 'TAG-888',
    ]);
    VehicleTagApplication::create([
        'resident_id' => $admin->id,
        'make' => 'Honda',
        'model' => 'Jazz',
        'color' => 'Blue',
        'plate_number' => 'ZZ999999',
        'state' => Pending::$name,
    ]);

    Livewire::actingAs($admin)
        ->test(ManageVehicleApprovals::class)
        ->set('search', '8 - Crake Place')
        ->assertSee($match->plate_number)
        ->assertDontSee('ZZ999999')
        ->set('search', 'TAG-888')
        ->assertSee($match->plate_number)
        ->assertDontSee('ZZ999999')
        ->set('search', 'Amelia Vehicle')
        ->assertSee($match->plate_number)
        ->assertDontSee('ZZ999999');
});

it('filters vehicle tag applications by registration tag property and occupant', function (): void {
    $staff = vehicleUserWithPermissions(['vehicles.view', 'vehicles.approve']);
    $resident = vehicleUserWithPermissions(['vehicles.view']);
    $property = Property::create([
        'property_number' => '8',
        'street' => 'Crake Place',
        'status' => 'occupied',
    ]);
    $household = Household::create([
        'property_id' => $property->id,
        'household_name' => '8 Crake Household',
        'payment_status' => 'current',
    ]);
    $occupant = Occupant::create([
        'household_id' => $household->id,
        'user_id' => $resident->id,
        'name' => 'Farah Swanepoel',
        'email' => 'farah@example.test',
    ]);

    $match = VehicleTagApplication::create([
        'resident_id' => null,
        'household_id' => $household->id,
        'occupant_id' => $occupant->id,
        'make' => 'Isuzu',
        'model' => 'MUX',
        'color' => 'White',
        'plate_number' => 'CX10258',
        'state' => Approved::$name,
        'tag_number' => 'TAG-10258',
    ]);
    VehicleTagApplication::create([
        'resident_id' => $staff->id,
        'make' => 'Honda',
        'model' => 'Jazz',
        'color' => 'Blue',
        'plate_number' => 'ZZ999999',
        'state' => Approved::$name,
    ]);

    Livewire::actingAs($staff)
        ->test(ManageVehicleTags::class)
        ->set('search', '8 - Crake Place')
        ->assertSee($match->plate_number)
        ->assertDontSee('ZZ999999')
        ->set('search', 'TAG-10258')
        ->assertSee($match->plate_number)
        ->assertDontSee('ZZ999999')
        ->set('search', 'Farah Swanepoel')
        ->assertSee($match->plate_number)
        ->assertDontSee('ZZ999999');
});

it('limits resident searches and lists to the logged in residents linked property', function (): void {
    $resident = vehicleUserWithPermissions(['occupancy.view', 'occupancy.create', 'vehicles.view', 'vehicles.create']);
    $otherResident = vehicleUserWithPermissions(['vehicles.view', 'vehicles.create']);
    $ownProperty = Property::create([
        'property_number' => 'VRP-301',
        'street' => 'Own Street',
        'status' => 'occupied',
    ]);
    $otherProperty = Property::create([
        'property_number' => 'VRP-302',
        'street' => 'Other Street',
        'status' => 'occupied',
    ]);
    $ownHousehold = Household::create([
        'property_id' => $ownProperty->id,
        'household_name' => 'Own Household',
        'payment_status' => 'current',
        'primary_contact_id' => null,
    ]);
    $otherHousehold = Household::create([
        'property_id' => $otherProperty->id,
        'household_name' => 'Other Household',
        'payment_status' => 'current',
        'primary_contact_id' => null,
    ]);
    $ownOccupant = Occupant::create([
        'household_id' => $ownHousehold->id,
        'user_id' => $resident->id,
        'name' => 'Own Resident',
    ]);
    $otherOccupant = Occupant::create([
        'household_id' => $otherHousehold->id,
        'user_id' => $otherResident->id,
        'name' => 'Other Resident',
    ]);

    Occupancy::create([
        'occupant_id' => $ownOccupant->id,
        'resident_id' => $resident->id,
        'property_id' => $ownProperty->id,
        'start_date' => now()->subMonth()->toDateString(),
        'status' => 'resident',
    ]);
    Occupancy::create([
        'occupant_id' => $otherOccupant->id,
        'resident_id' => $otherResident->id,
        'property_id' => $otherProperty->id,
        'start_date' => now()->subMonth()->toDateString(),
        'status' => 'resident',
    ]);

    VehicleTagApplication::create([
        'resident_id' => $resident->id,
        'household_id' => $ownHousehold->id,
        'occupant_id' => $ownOccupant->id,
        'make' => 'Toyota',
        'model' => 'Corolla',
        'color' => 'White',
        'plate_number' => 'OWN123',
        'application_reason' => 'new',
        'state' => Pending::$name,
    ]);
    VehicleTagApplication::create([
        'resident_id' => $otherResident->id,
        'household_id' => $otherHousehold->id,
        'occupant_id' => $otherOccupant->id,
        'make' => 'Honda',
        'model' => 'Jazz',
        'color' => 'Blue',
        'plate_number' => 'OTHER123',
        'application_reason' => 'new',
        'state' => Pending::$name,
    ]);

    Livewire::actingAs($resident)
        ->test(OccupancyDirectory::class)
        ->assertSee('Own Resident')
        ->assertSee('Own Street')
        ->assertDontSee('Other Resident')
        ->assertDontSee('Other Street')
        ->assertSet('property_id', $ownProperty->id)
        ->set('property_id', $otherProperty->id)
        ->set('occupant_name', 'Blocked Resident')
        ->set('status', 'resident')
        ->set('start_date', now()->toDateString())
        ->call('save')
        ->assertForbidden();

    Livewire::actingAs($resident)
        ->test(ManageVehicleTags::class)
        ->assertSee('OWN123')
        ->assertDontSee('OTHER123')
        ->set('residentSearch', 'Oth')
        ->assertDontSee('Other Resident')
        ->set('residentSearch', 'Own')
        ->assertSee('Own Resident');
});

it('does not overwrite an existing linked resident when adding another resident', function (): void {
    $resident = vehicleUserWithPermissions(['occupancy.view', 'occupancy.create', 'vehicles.view', 'vehicles.create']);
    $property = Property::create([
        'property_number' => 'VRP-401',
        'street' => 'Linked Street',
        'status' => 'occupied',
    ]);
    $household = Household::create([
        'property_id' => $property->id,
        'household_name' => 'Linked Household',
        'payment_status' => 'current',
        'primary_contact_id' => $resident->id,
    ]);
    $linkedOccupant = Occupant::create([
        'household_id' => $household->id,
        'user_id' => $resident->id,
        'name' => 'Original Resident',
        'email' => $resident->email,
    ]);
    Occupancy::create([
        'occupant_id' => $linkedOccupant->id,
        'resident_id' => $resident->id,
        'property_id' => $property->id,
        'start_date' => now()->subYear()->toDateString(),
        'status' => 'resident',
    ]);

    Livewire::actingAs($resident)
        ->test(OccupancyDirectory::class)
        ->set('occupant_name', 'Resident Wife')
        ->set('occupant_email', 'resident-wife@example.test')
        ->set('property_id', $property->id)
        ->set('status', 'resident')
        ->set('start_date', now()->toDateString())
        ->call('save')
        ->assertHasNoErrors();

    $linkedOccupant->refresh();
    $wife = Occupant::query()->where('email', 'resident-wife@example.test')->firstOrFail();

    expect($linkedOccupant->user_id)->toBe($resident->id)
        ->and($linkedOccupant->name)->toBe('Original Resident')
        ->and($wife->id)->not->toBe($linkedOccupant->id)
        ->and($wife->user_id)->toBeNull()
        ->and(Occupancy::query()->where('occupant_id', $wife->id)->where('property_id', $property->id)->exists())->toBeTrue();
});

it('submits after selecting a resident from the vehicle search field', function (): void {
    $resident = vehicleUserWithPermissions(['vehicles.view', 'vehicles.create']);
    $property = Property::create([
        'property_number' => 'VRP-501',
        'street' => 'Search Street',
        'status' => 'occupied',
    ]);
    $household = Household::create([
        'property_id' => $property->id,
        'household_name' => 'Search Household',
        'payment_status' => 'current',
        'primary_contact_id' => $resident->id,
    ]);
    $occupant = Occupant::create([
        'household_id' => $household->id,
        'user_id' => null,
        'name' => 'Search Resident',
    ]);
    Occupancy::create([
        'occupant_id' => $occupant->id,
        'resident_id' => null,
        'property_id' => $property->id,
        'start_date' => now()->subMonth()->toDateString(),
        'status' => 'resident',
    ]);

    Livewire::actingAs($resident)
        ->test(ManageVehicleTags::class)
        ->set('residentSearch', 'Sea')
        ->assertSee('Search Resident')
        ->call('selectResident', $occupant->id)
        ->assertSet('occupantId', $occupant->id)
        ->assertSet('residentSearch', 'Search Resident - VRP-501 Search Street')
        ->assertDontSee('No matching residents found.')
        ->set('make', 'VW')
        ->set('model', 'Polo')
        ->set('color', 'Blue')
        ->set('plateNumber', 'DD22GGGP')
        ->call('submit')
        ->assertHasNoErrors();

    expect(VehicleTagApplication::query()->where('occupant_id', $occupant->id)->where('plate_number', 'DD22GGGP')->exists())->toBeTrue();
});
