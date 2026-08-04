<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Packages\Households\Models\Household;
use Packages\Occupancy\Livewire\Pages\OccupancyDirectory;
use Packages\Occupancy\Models\Occupant;
use Packages\Occupancy\Models\Occupancy;
use Packages\Properties\Models\Property;
use Packages\Vehicles\Jobs\GenerateVehicleTagConfirmationPdf;
use Packages\Vehicles\Livewire\Admin\ManageVehicleApprovals;
use Packages\Vehicles\Livewire\Pages\ManageVehicleTags;
use Packages\Vehicles\Models\VehicleTagApplication;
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
    $staff = vehicleUserWithPermissions(['occupancy.view', 'occupancy.create', 'occupancy.update', 'occupancy.delete']);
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
        ->call('submit')
        ->assertHasNoErrors();

    $application = VehicleTagApplication::firstOrFail();

    expect($application->household_id)->toBe($household->id)
        ->and($application->occupant_id)->toBe($occupant->id)
        ->and($application->household->property_id)->toBe($property->id)
        ->and($application->plate_number)->toBe('CA123456')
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

    $application->state->transitionTo(Collected::class);
    $application->refresh();

    expect($application->state)->toBeInstanceOf(Collected::class)
        ->and($application->collected_by_id)->toBe($admin->id)
        ->and($application->collected_at)->not->toBeNull();
});
