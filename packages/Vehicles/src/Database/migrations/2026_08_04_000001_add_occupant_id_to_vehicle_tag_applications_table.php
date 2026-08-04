<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vehicle_tag_applications')) {
            return;
        }

        if (! Schema::hasColumn('vehicle_tag_applications', 'occupant_id')) {
            Schema::table('vehicle_tag_applications', function (Blueprint $table): void {
                $table->foreignId('occupant_id')
                    ->nullable()
                    ->after('household_id')
                    ->constrained('occupants')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('occupants')) {
            return;
        }

        DB::table('vehicle_tag_applications')
            ->whereNull('occupant_id')
            ->orderBy('id')
            ->chunkById(100, function ($applications): void {
                foreach ($applications as $application) {
                    $occupantId = DB::table('occupants')
                        ->where('household_id', $application->household_id)
                        ->where('user_id', $application->resident_id)
                        ->value('id');

                    if ($occupantId) {
                        DB::table('vehicle_tag_applications')
                            ->where('id', $application->id)
                            ->update(['occupant_id' => $occupantId]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('vehicle_tag_applications') && Schema::hasColumn('vehicle_tag_applications', 'occupant_id')) {
            Schema::table('vehicle_tag_applications', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('occupant_id');
            });
        }
    }
};
