<?php

namespace Packages\Finance\Console\Commands;

use Packages\Finance\Services\Billing\StatementGenerationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BillingGenerateStatementsCommand extends Command
{
    protected $signature = 'billing:statements {period? : Any date in the statement month} {--start= : Explicit period start date} {--end= : Explicit period end date} {--no-pdf : Store statement records without rendering statement files}';
    protected $description = 'Generate billing statements and PDF statement files.';

    public function handle(StatementGenerationService $statements): int
    {
        $period = Carbon::parse($this->argument('period') ?: now());
        $start = Carbon::parse($this->option('start') ?: $period->copy()->startOfMonth());
        $end = Carbon::parse($this->option('end') ?: $period->copy()->endOfMonth());
        $count = $statements->generateForPeriod($start, $end, ! $this->option('no-pdf'));
        $this->info("Generated {$count} statements for {$start->toDateString()} to {$end->toDateString()}.");

        return self::SUCCESS;
    }
}
