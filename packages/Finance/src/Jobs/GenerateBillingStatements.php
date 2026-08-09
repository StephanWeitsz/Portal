<?php

namespace Packages\Finance\Jobs;

use Packages\Finance\Services\Billing\StatementGenerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class GenerateBillingStatements implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $periodStart, public string $periodEnd, public bool $renderPdf = true)
    {
    }

    public function handle(StatementGenerationService $statements): void
    {
        $statements->generateForPeriod(Carbon::parse($this->periodStart), Carbon::parse($this->periodEnd), $this->renderPdf);
    }
}
