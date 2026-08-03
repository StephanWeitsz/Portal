<?php

use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default(PostType::Notice->value)->index();
            $table->string('title');
            $table->longText('body')->nullable();
            $table->json('metadata')->nullable();
            $table->string('moderation_status')->default(ModerationStatus::Pending->value)->index();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->text('moderation_note')->nullable();
            $table->boolean('featured')->default(false)->index();
            $table->boolean('comments_enabled')->default(true);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['type', 'moderation_status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_posts');
    }
};
