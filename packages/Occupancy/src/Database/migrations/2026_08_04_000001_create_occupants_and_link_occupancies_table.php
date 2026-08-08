<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('occupants')) {
            Schema::create('occupants', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('household_id')->nullable()->constrained('households')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('id_number')->nullable();
                $table->string('relationship')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('occupancies') && ! Schema::hasColumn('occupancies', 'occupant_id')) {
            Schema::table('occupancies', function (Blueprint $table): void {
                $table->foreignId('occupant_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('occupants')
                    ->nullOnDelete();
            });
        }

        $this->backfillOccupants();
        $this->makeResidentNullable();
    }

    public function down(): void
    {
        if (Schema::hasTable('occupancies') && Schema::hasColumn('occupancies', 'occupant_id')) {
            Schema::table('occupancies', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('occupant_id');
            });
        }

        if (Schema::hasTable('occupants') && ! Schema::hasTable('occupancies')) {
            Schema::dropIfExists('occupants');
        }
    }

    private function backfillOccupants(): void
    {
        if (! Schema::hasTable('occupancies') || ! Schema::hasColumn('occupancies', 'occupant_id')) {
            return;
        }

        DB::table('occupancies')
            ->whereNull('occupant_id')
            ->whereNotNull('resident_id')
            ->orderBy('id')
            ->chunkById(100, function ($occupancies): void {
                foreach ($occupancies as $occupancy) {
                    $user = DB::table('users')->where('id', $occupancy->resident_id)->first();

                    if (! $user) {
                        continue;
                    }

                    $occupant = DB::table('occupants')->where('user_id', $user->id)->first();

                    if (! $occupant) {
                        $occupantId = DB::table('occupants')->insertGetId([
                            'user_id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        $occupantId = $occupant->id;
                    }

                    DB::table('occupancies')
                        ->where('id', $occupancy->id)
                        ->update(['occupant_id' => $occupantId]);
                }
            });
    }

    private function makeResidentNullable(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasColumn('occupancies', 'resident_id')) {
            return;
        }

        DB::statement('ALTER TABLE occupancies MODIFY resident_id BIGINT UNSIGNED NULL');
    }
};
