<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Models\Payment;
use Packages\Finance\Models\PaymentReceipt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReceiptService
{
    public function generate(Payment $payment, string $disk = 'local'): PaymentReceipt
    {
        $payment->loadMissing('user');

        $receipt = PaymentReceipt::firstOrCreate(
            ['payment_id' => $payment->id],
            ['receipt_number' => 'RCT-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8)), 'disk' => $disk],
        );

        $path = 'receipts/' . $receipt->receipt_number . '.txt';

        Storage::disk($disk)->put($path, implode(PHP_EOL, [
            'Receipt: ' . $receipt->receipt_number,
            'Payment: ' . $payment->reference,
            'Resident: ' . ($payment->user?->name ?? $payment->user_id ?? 'Unallocated'),
            'Amount: ' . $payment->currency . ' ' . $payment->amount,
            'Paid at: ' . optional($payment->paid_at)->toDateTimeString(),
        ]));

        $receipt->forceFill([
            'disk' => $disk,
            'path' => $path,
            'generated_at' => now(),
        ])->save();

        return $receipt;
    }
}
