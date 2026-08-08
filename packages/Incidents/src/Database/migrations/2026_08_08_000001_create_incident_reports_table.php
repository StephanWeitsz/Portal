<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reported_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('captured_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('reporter_name')->nullable();
            $table->string('reporter_contact')->nullable();
            $table->string('category')->index();
            $table->string('source')->index();
            $table->string('severity')->index();
            $table->string('state')->index();
            $table->string('title');
            $table->text('description');
            $table->string('location')->nullable();
            $table->string('reference_number')->nullable()->unique();
            $table->timestamp('occurred_at')->nullable()->index();
            $table->timestamp('reported_at')->nullable()->index();
            $table->timestamp('investigating_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('actions_taken')->nullable();
            $table->text('resolution')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'state']);
            $table->index(['severity', 'state']);
            $table->index(['reported_by_id', 'state']);
            $table->index(['assigned_to_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_reports');
    }
};
