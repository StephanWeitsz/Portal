<?php

namespace Packages\Finance\Jobs;

use Packages\Finance\Models\Payment;
use Packages\Finance\Services\Payments\ReconciliationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReconcilePayment implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public Payment $payment)
    {
        $this->onQueue('reconciliation');
    }

    public function handle(ReconciliationService $reconciliation): void
    {
        $reconciliation->reconcile($this->payment);
    }
}
