<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Packages\Documents\Models\CommitteeDocument;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 120)->index();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('status', 40)->default(CommitteeDocument::STATUS_DRAFT)->index();
            $table->string('storage_provider', 40)->default(CommitteeDocument::PROVIDER_LOCAL)->index();
            $table->string('file_path')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->string('external_document_id')->nullable();
            $table->string('external_folder')->nullable();
            $table->date('review_date')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_documents');
    }
};
