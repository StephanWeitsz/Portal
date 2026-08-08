<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('hoa_rules')
            ->whereIn('status', ['active', 'published'])
            ->update(['status' => 'approved']);

        DB::table('hoa_rules')
            ->where('status', 'archived')
            ->update(['status' => 'discard']);
    }

    public function down(): void
    {
        DB::table('hoa_rules')
            ->where('status', 'discard')
            ->update(['status' => 'archived']);
    }
};
