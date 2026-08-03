<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hoa_rule_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hoa_rule_id')->constrained('hoa_rules')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('category');
            $table->string('title');
            $table->text('description');
            $table->date('effective_date')->nullable();
            $table->string('status', 40);
            $table->foreignId('changed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['hoa_rule_id', 'version']);
            $table->index(['hoa_rule_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hoa_rule_versions');
    }
};
