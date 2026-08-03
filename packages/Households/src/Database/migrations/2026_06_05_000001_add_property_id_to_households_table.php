<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('households', function (Blueprint $table): void {
            if (! Schema::hasColumn('households', 'property_id')) {
                $table->foreignId('property_id')->nullable()->after('id')->constrained('properties')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('households', function (Blueprint $table): void {
            if (Schema::hasColumn('households', 'property_id')) {
                $table->dropConstrainedForeignId('property_id');
            }
        });
    }
};
