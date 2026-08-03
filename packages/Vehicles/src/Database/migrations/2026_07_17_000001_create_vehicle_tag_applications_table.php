<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_tag_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('collected_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('make');
            $table->string('model');
            $table->string('color');
            $table->string('plate_number', 32);
            $table->string('state')->index();
            $table->text('rejection_reason')->nullable();
            $table->string('confirmation_disk')->nullable();
            $table->string('confirmation_path')->nullable();
            $table->string('qr_code_payload')->nullable();
            $table->string('qr_code_path')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();

            $table->index(['resident_id', 'state']);
            $table->index('plate_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_tag_applications');
    }
};
