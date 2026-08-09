<?php

namespace Packages\Finance\Jobs;

use Packages\Finance\Models\PaymentImport;
use Packages\Finance\Services\Payments\EftCsvImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessPaymentImport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public PaymentImport $import)
    {
        $this->onQueue('imports');
    }

    public function handle(EftCsvImportService $imports): void
    {
        $imports->import($this->import);
    }
}
