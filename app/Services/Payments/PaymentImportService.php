<?php

namespace App\Services\Payments;

use App\Jobs\ProcessPaymentImport;
use App\Models\PaymentImport;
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
}
