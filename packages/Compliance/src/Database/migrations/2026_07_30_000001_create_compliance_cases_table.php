<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_cases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type')->index();
            $table->string('state')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('rule_reference')->nullable();
            $table->date('occurred_on')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['resident_id', 'state']);
            $table->index(['type', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_cases');
    }
};
