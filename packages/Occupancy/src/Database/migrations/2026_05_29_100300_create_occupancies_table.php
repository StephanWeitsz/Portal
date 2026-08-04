<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('occupants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('household_id')->nullable()->constrained('households')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('id_number')->nullable();
            $table->string('relationship')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('occupancies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('occupant_id')->nullable()->constrained('occupants')->nullOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable()->index();
            $table->string('status')->default('tenant')->index();
            $table->timestamps();

            $table->index(['property_id', 'start_date', 'end_date']);
            $table->index(['resident_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupancies');
        Schema::dropIfExists('occupants');
    }
};
