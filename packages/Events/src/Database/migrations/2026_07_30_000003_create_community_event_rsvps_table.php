<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_event_rsvps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_event_id')->constrained('community_events')->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('party_size')->default(1);
            $table->string('status', 24)->default('confirmed')->index();
            $table->text('note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['community_event_id', 'resident_id']);
            $table->index(['resident_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_event_rsvps');
    }
};
