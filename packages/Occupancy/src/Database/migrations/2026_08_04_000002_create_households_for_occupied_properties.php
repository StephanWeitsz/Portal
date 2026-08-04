<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('occupancies') || ! Schema::hasTable('households') || ! Schema::hasTable('properties')) {
            return;
        }

        $propertyIds = DB::table('occupancies')
            ->select('occupancies.property_id')
            ->whereNotNull('occupancies.property_id')
            ->leftJoin('households', 'households.property_id', '=', 'occupancies.property_id')
            ->whereNull('households.id')
            ->distinct()
            ->pluck('occupancies.property_id');

        $propertyIds->each(function (int $propertyId): void {
            $property = DB::table('properties')->find($propertyId);

            DB::table('households')->insert([
                'property_id' => $propertyId,
                'household_name' => $this->householdName($property),
                'payment_status' => 'current',
                'primary_contact_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        //
    }

    private function householdName(?object $property): string
    {
        if (! $property) {
            return 'Property Household';
        }

        return trim("{$property->property_number} {$property->street} Household");
    }
};
