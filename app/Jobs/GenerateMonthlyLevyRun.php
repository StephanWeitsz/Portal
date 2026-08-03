<?php

namespace App\Jobs;

use App\Services\Billing\BillingCycleService;
use App\Services\Billing\InvoiceGenerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class GenerateMonthlyLevyRun implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $periodStart, public ?float $defaultLevyAmount = null, public bool $generateInvoices = true)
    {
    }

    public function handle(BillingCycleService $cycles, InvoiceGenerationService $invoices): void
    {
        $cycle = $cycles->createMonthlyCycle(Carbon::parse($this->periodStart), defaultLevyAmount: $this->defaultLevyAmount);
        $cycles->generateMonthlyLevies($cycle);

        if ($this->generateInvoices) {
            $invoices->generateForCycle($cycle);
        }
    }
}
