<?php

namespace Packages\Finance\Console\Commands;

use Packages\Finance\Services\Billing\BillingCycleService;
use Packages\Finance\Services\Billing\InvoiceGenerationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BillingCreateSpecialLevyCommand extends Command
{
    protected $signature = 'billing:special-levy {name : Description/name of the special levy} {amount : Amount per account} {--charge-date= : Charge date, defaults to today} {--due-date= : Due date, defaults to 30 days after charge date} {--account=* : Optional billing account IDs to include} {--no-invoices : Generate charges only}';
    protected $description = 'Create a special levy for all active accounts or selected accounts.';

    public function handle(BillingCycleService $cycles, InvoiceGenerationService $invoices): int
    {
        $chargeDate = Carbon::parse($this->option('charge-date') ?: now());
        $dueDate = $this->option('due-date') ? Carbon::parse($this->option('due-date')) : $chargeDate->copy()->addDays(30);
        $cycle = $cycles->createSpecialLevy($this->argument('name'), $chargeDate, $dueDate, (float) $this->argument('amount'), $this->option('account') ?: null);
        $invoiceCount = $this->option('no-invoices') ? 0 : $invoices->generateForCycle($cycle);
        $this->info("Created special levy cycle {$cycle->name}.");
        $this->info("Generated {$invoiceCount} invoices.");

        return self::SUCCESS;
    }
}
