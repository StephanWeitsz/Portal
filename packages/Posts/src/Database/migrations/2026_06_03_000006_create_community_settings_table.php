<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        DB::table('community_settings')->insert([
            ['key' => 'posting_disabled', 'value' => json_encode(['enabled' => false]), 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'marketplace', 'value' => json_encode(['max_active_ads' => 3, 'expires_after_days' => 7]), 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('community_settings');
    }
};
