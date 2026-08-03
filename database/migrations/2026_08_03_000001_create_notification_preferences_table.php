<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('channel', 40);
            $table->boolean('enabled')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'category', 'channel'], 'notification_preferences_unique');
            $table->index(['category', 'channel', 'enabled'], 'notification_preferences_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
