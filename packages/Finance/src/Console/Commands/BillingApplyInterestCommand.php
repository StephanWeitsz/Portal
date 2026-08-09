<?php

namespace Packages\Finance\Console\Commands;

use Packages\Finance\Services\Billing\PenaltyAndInterestService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BillingApplyInterestCommand extends Command
{
    protected $signature = 'billing:interest {rate : Monthly interest rate percentage} {--as-of= : Processing date, defaults to today} {--grace-days=0 : Number of days after due date before interest applies}';
    protected $description = 'Apply interest to overdue billing account balances.';

    public function handle(PenaltyAndInterestService $service): int
    {
        $count = $service->applyInterest((float) $this->argument('rate'), Carbon::parse($this->option('as-of') ?: now()), (int) $this->option('grace-days'));
        $this->info("Created {$count} interest charges.");

        return self::SUCCESS;
    }
}
