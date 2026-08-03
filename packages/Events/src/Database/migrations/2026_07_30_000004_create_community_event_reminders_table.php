<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('community_event_reminders')) {
            Schema::table('community_event_reminders', function (Blueprint $table): void {
                if (! $this->anyIndexExists(['community_event_reminders_send_at_index', 'event_reminders_send_at_index'])) {
                    $table->index('send_at', 'event_reminders_send_at_index');
                }

                if (! $this->anyIndexExists(['event_reminders_event_minutes_unique'])) {
                    $table->unique(['community_event_id', 'minutes_before'], 'event_reminders_event_minutes_unique');
                }
            });

            return;
        }

        Schema::create('community_event_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_event_id')->constrained('community_events')->cascadeOnDelete();
            $table->unsignedInteger('minutes_before');
            $table->timestamp('send_at');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('send_at', 'event_reminders_send_at_index');
            $table->unique(['community_event_id', 'minutes_before'], 'event_reminders_event_minutes_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_event_reminders');
    }

    private function anyIndexExists(array $names): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'community_event_reminders')
            ->whereIn('index_name', $names)
            ->exists();
    }
};
