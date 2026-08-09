<?php

namespace Packages\Finance\Console\Commands;

use Packages\Finance\Services\Billing\BillingCycleService;
use Packages\Finance\Services\Billing\InvoiceGenerationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BillingRunMonthlyCommand extends Command
{
    protected $signature = 'billing:run-monthly {period? : Any date in the month to bill} {--amount= : Override monthly levy amount for every active account} {--no-invoices : Generate charges only}';
    protected $description = 'Generate monthly levy charges and optional invoices.';

    public function handle(BillingCycleService $cycles, InvoiceGenerationService $invoices): int
    {
        $period = Carbon::parse($this->argument('period') ?: now())->startOfMonth();
        $cycle = $cycles->createMonthlyCycle($period, defaultLevyAmount: $this->option('amount') !== null ? (float) $this->option('amount') : null);
        $charges = $cycles->generateMonthlyLevies($cycle);
        $invoiceCount = $this->option('no-invoices') ? 0 : $invoices->generateForCycle($cycle);
        $this->info("Generated {$charges} levy charges for {$cycle->name}.");
        $this->info("Generated {$invoiceCount} invoices.");

        return self::SUCCESS;
    }
}
