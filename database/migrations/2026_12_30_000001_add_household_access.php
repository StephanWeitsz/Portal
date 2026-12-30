<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resident_applications', function (Blueprint $table) {
            $table->string('owner_residence')->nullable();
        });
        Schema::table('occupancies', function (Blueprint $table) {
            // Null roles are historical records requiring manual review.
            $table->string('household_role')->nullable()->index();
            $table->foreignId('household_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('tenancy_id')->nullable()->constrained('occupancies')->restrictOnDelete();
        });
        Schema::create('household_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('occupancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by')->constrained('users');
            $table->string('email');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tenancy_endings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('occupancy_id')->unique()->constrained();
            $table->foreignId('requested_by')->constrained('users');
            $table->date('effective_on')->index();
            $table->text('reason');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenancy_endings');
        Schema::dropIfExists('household_invitations');
        Schema::table('occupancies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenancy_id');
            $table->dropConstrainedForeignId('household_id');
            $table->dropColumn('household_role');
        });
        Schema::table('resident_applications', fn (Blueprint $table) => $table->dropColumn('owner_residence'));
    }
};
