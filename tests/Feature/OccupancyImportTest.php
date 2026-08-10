<?php

use Illuminate\Support\Facades\Artisan;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;

it('flags missing households during occupancy import instead of creating them', function (): void {
    Property::create([
        'property_number' => '8',
        'street' => 'Crake Place',
        'status' => 'active',
    ]);

    $path = tempnam(sys_get_temp_dir(), 'occupancy-import-');
    file_put_contents($path, implode("\n", [
        'property_number,street,household_name,occupant_name,occupant_email,status',
        '8,Crake,8 Crake Household,Amelia Resident,amelia@example.test,resident',
    ]));

    try {
        $exitCode = Artisan::call('occupancy:import', ['file' => $path]);
    } finally {
        @unlink($path);
    }

    expect($exitCode)->toBe(1)
        ->and(Household::query()->count())->toBe(0)
        ->and(Occupant::query()->count())->toBe(0)
        ->and(Occupancy::query()->count())->toBe(0);
});

it('imports occupancy into the household linked to the matched property', function (): void {
    $property = Property::create([
        'property_number' => '1',
        'street' => 'Avoset Road',
        'status' => 'active',
    ]);
    $household = Household::create([
        'property_id' => $property->id,
        'household_name' => 'CHEVALYA NAICKER',
        'payment_status' => 'Current',
    ]);

    $path = tempnam(sys_get_temp_dir(), 'occupancy-import-');
    file_put_contents($path, implode("\n", [
        'property_number,street,household_name,occupant_name,occupant_email,status',
        '1,Avocet,1 Avocet Household,Chevalya Naicker,chevalya@example.test,resident',
    ]));

    try {
        $exitCode = Artisan::call('occupancy:import', ['file' => $path]);
    } finally {
        @unlink($path);
    }

    expect($exitCode)->toBe(0);

    $occupant = Occupant::query()->where('email', 'chevalya@example.test')->firstOrFail();

    expect($occupant->household_id)->toBe($household->id)
        ->and(Occupancy::query()->where('occupant_id', $occupant->id)->where('property_id', $property->id)->exists())->toBeTrue();
});
