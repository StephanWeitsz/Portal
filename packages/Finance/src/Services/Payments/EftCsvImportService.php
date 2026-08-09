<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Jobs\ReconcilePayment;
use Packages\Finance\Models\Payment;
use Packages\Finance\Models\PaymentImport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EftCsvImportService
{
    public function import(PaymentImport $import): void
    {
        $import->forceFill(['status' => 'processing', 'started_at' => now()])->save();

        $errors = [];
        $processed = 0;
        $matched = 0;
        $failed = 0;
        $stream = Storage::disk($import->disk)->readStream($import->path);

        if ($stream === false) {
            $import->forceFill([
                'status' => 'failed',
                'errors' => ['Unable to read import file.'],
                'finished_at' => now(),
            ])->save();

            return;
        }

        $headers = null;

        while (($row = fgetcsv($stream)) !== false) {
            if ($headers === null) {
                $headers = array_map(fn ($header) => Str::snake(trim((string) $header)), $row);
                continue;
            }

            $processed++;
            $record = array_combine($headers, $row);

            if ($record === false) {
                $failed++;
                $errors[] = "Row {$processed}: invalid column count.";
                continue;
            }

            $amount = (float) ($record['amount'] ?? $record['credit'] ?? 0);
            $externalReference = trim((string) ($record['reference'] ?? $record['transaction_reference'] ?? ''));

            if ($amount <= 0 || $externalReference === '') {
                $failed++;
                $errors[] = "Row {$processed}: missing amount or reference.";
                continue;
            }

            $payment = Payment::firstOrCreate(
                ['provider' => 'eft', 'external_reference' => $externalReference],
                [
                    'reference' => 'EFT-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6)),
                    'type' => Payment::TYPE_EFT,
                    'status' => Payment::STATUS_UNALLOCATED,
                    'amount' => $amount,
                    'currency' => $record['currency'] ?? 'ZAR',
                    'paid_at' => $this->parseDate($record['paid_at'] ?? $record['date'] ?? null),
                    'metadata' => ['import_id' => $import->id, 'row' => $record],
                ],
            );

            if ($payment->wasRecentlyCreated) {
                $matched++;
                ReconcilePayment::dispatch($payment);
            }
        }

        if (is_resource($stream)) {
            fclose($stream);
        }

        $import->forceFill([
            'status' => $failed > 0 ? 'completed_with_errors' : 'completed',
            'total_rows' => $processed,
            'processed_rows' => $processed,
            'matched_rows' => $matched,
            'failed_rows' => $failed,
            'errors' => $errors,
            'finished_at' => now(),
        ])->save();
    }

    private function parseDate(?string $value): mixed
    {
        return $value ? Carbon::parse($value) : now();
    }
}
