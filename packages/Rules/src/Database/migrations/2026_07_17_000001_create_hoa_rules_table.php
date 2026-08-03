<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hoa_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('category')->index();
            $table->string('title');
            $table->text('description');
            $table->date('effective_date')->nullable()->index();
            $table->string('status', 40)->default('draft')->index();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'status']);
            $table->index(['title', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hoa_rules');
    }
};
