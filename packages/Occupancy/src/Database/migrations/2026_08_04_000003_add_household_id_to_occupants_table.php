<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('occupants')) {
            return;
        }

        if (! Schema::hasColumn('occupants', 'household_id')) {
            Schema::table('occupants', function (Blueprint $table): void {
                $table->foreignId('household_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('households')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('occupancies') || ! Schema::hasTable('households')) {
            return;
        }

        DB::table('occupants')
            ->whereNull('household_id')
            ->orderBy('id')
            ->chunkById(100, function ($occupants): void {
                foreach ($occupants as $occupant) {
                    $householdId = DB::table('occupancies')
                        ->join('households', 'households.property_id', '=', 'occupancies.property_id')
                        ->where('occupancies.occupant_id', $occupant->id)
                        ->whereNull('occupancies.end_date')
                        ->orderByDesc('occupancies.start_date')
                        ->value('households.id');

                    if ($householdId) {
                        DB::table('occupants')
                            ->where('id', $occupant->id)
                            ->update(['household_id' => $householdId]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('occupants') && Schema::hasColumn('occupants', 'household_id') && ! Schema::hasTable('occupancies')) {
            Schema::table('occupants', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('household_id');
            });
        }
    }
};
