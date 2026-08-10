<?php

use Illuminate\Support\Facades\Artisan;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;
use Packages\Vehicles\Models\VehicleTagApplication;

it('imports vehicles by matching occupants through property occupancy instead of the first household', function (): void {
    $property = Property::create([
        'property_number' => '10',
        'street' => 'Majuba Street',
        'status' => 'active',
    ]);

    Household::create([
        'property_id' => $property->id,
        'household_name' => 'S GINA',
        'payment_status' => 'current',
    ]);
    $occupantHousehold = Household::create([
        'property_id' => $property->id,
        'household_name' => '10 Majuba Household',
        'payment_status' => 'current',
    ]);

    $occupant = Occupant::create([
        'household_id' => $occupantHousehold->id,
        'name' => 'Sipho Gina',
        'email' => 'siphogina@gmail.com',
    ]);

    Occupancy::create([
        'occupant_id' => $occupant->id,
        'property_id' => $property->id,
        'start_date' => now()->subYear()->toDateString(),
        'status' => 'resident',
    ]);

    $path = tempnam(sys_get_temp_dir(), 'vehicle-import-');
    file_put_contents($path, implode("\n", [
        'property_number,street,occupant_email,occupant_name,plate_number,make,model,color,application_reason,state',
        '10,Majuba,siphogina@gmail.com,Sipho Gina,MW 33 FP GP,Mahindra,,White,other,pending',
    ]));

    try {
        $exitCode = Artisan::call('vehicles:import', ['file' => $path]);
    } finally {
        @unlink($path);
    }

    expect($exitCode)->toBe(0);

    $application = VehicleTagApplication::query()->where('plate_number', 'MW 33 FP GP')->firstOrFail();

    expect($application->occupant_id)->toBe($occupant->id)
        ->and($application->household_id)->toBe($occupantHousehold->id)
        ->and($application->resident_id)->toBeNull()
        ->and($application->model)->toBe('Unknown');
});
