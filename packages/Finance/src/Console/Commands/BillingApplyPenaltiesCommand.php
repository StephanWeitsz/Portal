<?php

namespace Packages\Finance\Console\Commands;

use Packages\Finance\Services\Billing\PenaltyAndInterestService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BillingApplyPenaltiesCommand extends Command
{
    protected $signature = 'billing:penalties {amount : Fixed penalty amount} {--as-of= : Processing date, defaults to today} {--grace-days=0 : Number of days after due date before a penalty applies}';
    protected $description = 'Apply fixed penalties to overdue billing accounts.';

    public function handle(PenaltyAndInterestService $service): int
    {
        $count = $service->applyPenalties((float) $this->argument('amount'), Carbon::parse($this->option('as-of') ?: now()), (int) $this->option('grace-days'));
        $this->info("Created {$count} penalty charges.");

        return self::SUCCESS;
    }
}
