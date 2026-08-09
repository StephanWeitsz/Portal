<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Models\Payment;
use Illuminate\Support\Facades\Storage;

class PaymentReportExportService
{
    public function exportCsv(array $filters = [], string $disk = 'local'): string
    {
        $path = 'exports/payments-' . now()->format('YmdHis') . '.csv';
        $stream = fopen('php://temp', 'w+');

        fputcsv($stream, ['reference', 'external_reference', 'resident_id', 'provider', 'type', 'status', 'amount', 'allocated_amount', 'balance', 'paid_at']);

        Payment::query()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->orderBy('created_at')
            ->chunkById(500, function ($payments) use ($stream): void {
                foreach ($payments as $payment) {
                    fputcsv($stream, [
                        $payment->reference,
                        $payment->external_reference,
                        $payment->user_id,
                        $payment->provider,
                        $payment->type,
                        $payment->status,
                        $payment->amount,
                        $payment->allocated_amount,
                        $payment->balance,
                        optional($payment->paid_at)->toDateTimeString(),
                    ]);
                }
            });

        rewind($stream);
        Storage::disk($disk)->put($path, stream_get_contents($stream));
        fclose($stream);

        return $path;
    }
}
