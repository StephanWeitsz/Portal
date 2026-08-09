<?php

namespace Packages\Finance\Console\Commands;

use Packages\Finance\Services\Billing\FinancialSummaryService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BillingSummaryCommand extends Command
{
    protected $signature = 'billing:summary {period? : Any date in the summary month} {--start= : Explicit period start date} {--end= : Explicit period end date}';
    protected $description = 'Show levy, collections, outstanding balance, and account aging totals.';

    public function handle(FinancialSummaryService $summaries): int
    {
        $period = Carbon::parse($this->argument('period') ?: now());
        $start = Carbon::parse($this->option('start') ?: $period->copy()->startOfMonth());
        $end = Carbon::parse($this->option('end') ?: $period->copy()->endOfMonth());
        $this->line(json_encode($summaries->summary($start, $end), JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
