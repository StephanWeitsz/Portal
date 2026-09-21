<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Jobs\ProcessFinanceLedgerImport;
use Packages\Finance\Jobs\ProcessPaymentImport;
use Packages\Finance\Models\PaymentImport;
use App\Models\User;

class PaymentImportService
{
    public function createEftImport(User $uploadedBy, string $disk, string $path): PaymentImport
    {
        $import = PaymentImport::create([
            'uploaded_by' => $uploadedBy->id,
            'source' => 'eft_csv',
            'disk' => $disk,
            'path' => $path,
            'status' => 'queued',
        ]);

        ProcessPaymentImport::dispatch($import);

        return $import;
    }

    public function createLedgerImport(User $uploadedBy, string $disk, string $path): PaymentImport
    {
        $import = PaymentImport::create([
            'uploaded_by' => $uploadedBy->id,
            'source' => 'finance_ledger_csv',
            'disk' => $disk,
            'path' => $path,
            'status' => 'queued',
        ]);

        ProcessFinanceLedgerImport::dispatch($import);

        return $import;
    }
}
