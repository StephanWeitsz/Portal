<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ledger_transaction_id')->constrained('ledger_transactions')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('household_id')->nullable()->constrained('households')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('entry_type')->index();
            $table->string('direction')->index();
            $table->decimal('amount', 12, 2);
            $table->date('effective_date')->index();
            $table->string('description')->nullable();
            $table->nullableMorphs('reference');
            $table->foreignId('reversed_ledger_entry_id')->nullable()->constrained('ledger_entries')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'effective_date']);
            $table->index(['household_id', 'effective_date']);
            $table->index(['owner_id', 'effective_date']);
            $table->index(['entry_type', 'effective_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
