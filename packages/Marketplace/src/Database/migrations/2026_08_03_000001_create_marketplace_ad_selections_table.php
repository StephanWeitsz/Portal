<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_ad_selections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('selected_at');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['community_post_id', 'user_id']);
            $table->index(['user_id', 'selected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_ad_selections');
    }
};
