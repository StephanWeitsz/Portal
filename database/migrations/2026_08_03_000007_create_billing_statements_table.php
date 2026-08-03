<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('billing_statements')) {
            Schema::table('billing_statements', function (Blueprint $table): void {
                if (! $this->anyIndexExists(['billing_statements_statement_number_unique', 'billing_stmt_number_unique'])) {
                    $table->unique('statement_number', 'billing_stmt_number_unique');
                }

                if (! $this->anyIndexExists(['billing_statements_period_start_index', 'billing_stmt_period_start_index'])) {
                    $table->index('period_start', 'billing_stmt_period_start_index');
                }

                if (! $this->anyIndexExists(['billing_statements_period_end_index', 'billing_stmt_period_end_index'])) {
                    $table->index('period_end', 'billing_stmt_period_end_index');
                }

                if (! $this->anyIndexExists(['billing_stmt_account_period_unique'])) {
                    $table->unique(['billing_account_id', 'period_start', 'period_end'], 'billing_stmt_account_period_unique');
                }
            });

            return;
        }

        Schema::create('billing_statements', function (Blueprint $table) {
            $table->id();
            $table->string('statement_number');
            $table->foreignId('billing_account_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('charges_total', 12, 2)->default(0);
            $table->decimal('payments_total', 12, 2)->default(0);
            $table->decimal('closing_balance', 12, 2)->default(0);
            $table->json('aging')->nullable();
            $table->json('transactions')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique('statement_number', 'billing_stmt_number_unique');
            $table->index('period_start', 'billing_stmt_period_start_index');
            $table->index('period_end', 'billing_stmt_period_end_index');
            $table->unique(['billing_account_id', 'period_start', 'period_end'], 'billing_stmt_account_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_statements');
    }

    private function anyIndexExists(array $names): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'billing_statements')
            ->whereIn('index_name', $names)
            ->exists();
    }
};
