<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_tag_applications', function (Blueprint $table): void {
            if (! Schema::hasColumn('vehicle_tag_applications', 'application_reason')) {
                $table->string('application_reason')->default('new')->after('plate_number');
                $table->string('other_reason')->nullable()->after('application_reason');
                $table->string('replaced_plate_number', 32)->nullable()->after('other_reason');
                $table->string('tag_number')->nullable()->after('rejection_reason');
                $table->decimal('tag_fee_amount', 10, 2)->nullable()->after('tag_number');
                $table->timestamp('fee_received_at')->nullable()->after('tag_fee_amount');
                $table->timestamp('approval_notification_sent_at')->nullable()->after('fee_received_at');
            }

            if (! Schema::hasColumn('vehicle_tag_applications', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        foreach (['users', 'properties', 'households', 'ownerships', 'occupancies', 'occupants'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('vehicle_tag_applications', function (Blueprint $table): void {
            foreach (['application_reason', 'other_reason', 'replaced_plate_number', 'tag_number', 'tag_fee_amount', 'fee_received_at', 'approval_notification_sent_at'] as $column) {
                if (Schema::hasColumn('vehicle_tag_applications', $column)) {
                    $table->dropColumn($column);
                }
            }

            if (Schema::hasColumn('vehicle_tag_applications', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        foreach (['users', 'properties', 'households', 'ownerships', 'occupancies', 'occupants'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'deleted_at')) {
                    $table->dropSoftDeletes();
                }
            });
        }
    }
};
