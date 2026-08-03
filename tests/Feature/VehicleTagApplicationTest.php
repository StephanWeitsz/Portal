<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Packages\Vehicles\Jobs\GenerateVehicleTagConfirmationPdf;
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

it('lets residents submit and admins approve vehicle tag applications', function (): void {
    Storage::fake('local');

    $resident = vehicleUserWithPermissions(['vehicles.view', 'vehicles.create', 'vehicles.update']);
    $admin = vehicleUserWithPermissions(['vehicles.view', 'vehicles.approve']);

    $this->actingAs($resident)
        ->get(route('vehicles.index'))
        ->assertOk();

    $application = VehicleTagApplication::create([
        'resident_id' => $resident->id,
        'make' => 'Toyota',
        'model' => 'Corolla',
        'color' => 'White',
        'plate_number' => 'CA123456',
        'state' => Pending::$name,
    ]);

    $this->actingAs($admin);
    $application->state->transitionTo(Approved::class);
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
