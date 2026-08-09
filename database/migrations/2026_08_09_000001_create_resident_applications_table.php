<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'access_status')) {
                $table->string('access_status')->default('approved')->after('password')->index();
            }
        });

        Schema::create('resident_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('status')->default('pending')->index();
            $table->string('applicant_name');
            $table->string('applicant_email')->index();
            $table->string('phone')->nullable();
            $table->string('id_number')->nullable();
            $table->string('relationship');
            $table->string('occupancy_type')->default('resident')->index();
            $table->text('application_notes')->nullable();
            $table->string('proof_disk')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_original_name')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_applications');

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'access_status')) {
                $table->dropColumn('access_status');
            }
        });
    }
};
