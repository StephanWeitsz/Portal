<?php

namespace Packages\Finance\Jobs;

use Packages\Finance\Services\Billing\PenaltyAndInterestService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class ApplyBillingPenalties implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public float $amount, public ?string $asOf = null, public int $graceDays = 0)
    {
    }

    public function handle(PenaltyAndInterestService $service): void
    {
        $service->applyPenalties($this->amount, $this->asOf ? Carbon::parse($this->asOf) : now(), $this->graceDays);
    }
}
