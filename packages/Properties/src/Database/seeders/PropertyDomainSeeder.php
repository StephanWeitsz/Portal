<?php

namespace Packages\Properties\Database\seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Ownerships\Models\Ownership;
use Packages\Properties\Models\Property;

class PropertyDomainSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::query()->limit(3)->get();

        if ($users->isEmpty()) {
            $users = collect([
                User::factory()->create(['name' => 'Alex Owner', 'email' => 'owner@example.com']),
                User::factory()->create(['name' => 'Sam Resident', 'email' => 'resident@example.com']),
            ]);
        }

        $primaryContact = $users->first();
        $resident = $users->get(1) ?? $primaryContact;

        $property = Property::firstOrCreate(
            ['property_number' => 'VRP-001'],
            ['street' => 'Main Estate Road', 'section' => 'A', 'status' => 'active'],
        );

        $household = Household::firstOrCreate(
            ['household_name' => 'VRP-001 Household'],
            ['payment_status' => 'current', 'primary_contact_id' => $primaryContact->id],
        );

        $household->users()->syncWithoutDetaching([
            $primaryContact->id => ['relationship' => 'owner', 'is_primary' => true],
            $resident->id => ['relationship' => 'resident', 'is_primary' => false],
        ]);

        Ownership::firstOrCreate(
            ['owner_id' => $primaryContact->id, 'property_id' => $property->id, 'start_date' => now()->startOfYear()->toDateString()],
            ['ownership_percentage' => 100, 'end_date' => null],
        );

        Occupancy::firstOrCreate(
            ['resident_id' => $resident->id, 'property_id' => $property->id, 'start_date' => now()->startOfYear()->toDateString()],
            ['status' => 'owner', 'end_date' => null],
        );

        $property->update(['status' => 'occupied']);
    }
}
