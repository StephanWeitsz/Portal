<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('query_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category');
            $table->string('subject');
            $table->text('description');
            $table->string('state')->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['resident_id', 'state']);
            $table->index(['assigned_to_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('query_tickets');
    }
};
