<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_events', function (Blueprint $table): void {
            $table->boolean('proxy_voting_enabled')->default(false)->after('rsvp_closes_at');
        });

        Schema::table('community_event_rsvps', function (Blueprint $table): void {
            $table->string('proxy_name')->nullable()->after('note');
            $table->string('proxy_contact')->nullable()->after('proxy_name');
        });
    }

    public function down(): void
    {
        Schema::table('community_event_rsvps', function (Blueprint $table): void {
            $table->dropColumn(['proxy_name', 'proxy_contact']);
        });

        Schema::table('community_events', function (Blueprint $table): void {
            $table->dropColumn('proxy_voting_enabled');
        });
    }
};
