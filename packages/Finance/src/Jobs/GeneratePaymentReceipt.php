<?php

namespace Packages\Finance\Jobs;

use Packages\Finance\Models\Payment;
use Packages\Finance\Services\Payments\ReceiptService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GeneratePaymentReceipt implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public Payment $payment)
    {
        $this->onQueue('receipts');
    }

    public function handle(ReceiptService $receipts): void
    {
        $receipts->generate($this->payment);
    }
}
