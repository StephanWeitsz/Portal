<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('monthly')->index();
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_date');
            $table->string('status')->default('draft')->index();
            $table->decimal('levy_amount', 12, 2)->nullable();
            $table->decimal('penalty_amount', 12, 2)->default(0);
            $table->decimal('interest_rate', 8, 4)->default(0);
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['type', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_cycles');
    }
};
