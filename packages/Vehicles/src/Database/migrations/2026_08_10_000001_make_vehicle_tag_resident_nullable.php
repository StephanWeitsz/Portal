<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasColumn('vehicle_tag_applications', 'resident_id')) {
            return;
        }

        DB::statement('ALTER TABLE vehicle_tag_applications DROP FOREIGN KEY vehicle_tag_applications_resident_id_foreign');
        DB::statement('ALTER TABLE vehicle_tag_applications MODIFY resident_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE vehicle_tag_applications ADD CONSTRAINT vehicle_tag_applications_resident_id_foreign FOREIGN KEY (resident_id) REFERENCES users(id) ON DELETE SET NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasColumn('vehicle_tag_applications', 'resident_id')) {
            return;
        }

        DB::statement('ALTER TABLE vehicle_tag_applications DROP FOREIGN KEY vehicle_tag_applications_resident_id_foreign');
        DB::statement('ALTER TABLE vehicle_tag_applications MODIFY resident_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE vehicle_tag_applications ADD CONSTRAINT vehicle_tag_applications_resident_id_foreign FOREIGN KEY (resident_id) REFERENCES users(id) ON DELETE CASCADE');
    }
};
