<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_tag_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('vehicle_tag_applications', 'household_id')) {
                $table->foreignId('household_id')
                    ->nullable()
                    ->after('resident_id')
                    ->constrained('households')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_tag_applications', function (Blueprint $table): void {
            if (Schema::hasColumn('vehicle_tag_applications', 'household_id')) {
                $table->dropConstrainedForeignId('household_id');
            }
        });
    }
};
