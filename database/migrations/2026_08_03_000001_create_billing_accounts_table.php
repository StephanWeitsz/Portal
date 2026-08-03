<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_number')->unique();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('unit_id')->nullable()->index();
            $table->string('owner_name');
            $table->string('owner_email')->nullable();
            $table->string('property_reference')->nullable()->index();
            $table->string('status')->default('active')->index();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('monthly_levy_amount', 12, 2)->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_accounts');
    }
};
