<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_payments', function (Blueprint $table): void {
            $table->string('proof_disk')->nullable()->after('notes');
            $table->string('proof_path')->nullable()->after('proof_disk');
            $table->string('proof_original_name')->nullable()->after('proof_path');
            $table->string('proof_mime_type')->nullable()->after('proof_original_name');
            $table->unsignedBigInteger('proof_size')->nullable()->after('proof_mime_type');
        });
    }

    public function down(): void
    {
        Schema::table('billing_payments', function (Blueprint $table): void {
            $table->dropColumn([
                'proof_disk',
                'proof_path',
                'proof_original_name',
                'proof_mime_type',
                'proof_size',
            ]);
        });
    }
};
