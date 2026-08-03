<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_transactions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('transaction_number')->unique();
            $table->string('type')->index();
            $table->string('status')->default('posted')->index();
            $table->date('transaction_date')->index();
            $table->string('description')->nullable();
            $table->nullableMorphs('reference');
            $table->string('external_reference')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->foreignId('posted_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reversed_transaction_id')->nullable()->constrained('ledger_transactions')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_transactions');
    }
};
