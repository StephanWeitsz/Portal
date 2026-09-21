<?php

namespace Packages\Finance\Services\Payments;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Models\PaymentImport;
use Packages\Finance\Services\Billing\PaymentAllocationService;

class EftCsvImportService
{
    public function __construct(private readonly PaymentAllocationService $payments)
    {
    }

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
                $headers = array_map(fn ($header) => Str::snake(trim($this->stripBom((string) $header))), $row);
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
            $accountReference = trim((string) ($record['account_reference'] ?? $record['account'] ?? $record['billing_account'] ?? ''));

            if ($amount <= 0 || $externalReference === '') {
                $failed++;
                $errors[] = "Row {$processed}: missing amount or reference.";
                continue;
            }

            if ($accountReference === '') {
                $failed++;
                $errors[] = "Row {$processed}: missing account reference.";
                continue;
            }

            if (BillingPayment::query()->where('reference', $externalReference)->exists()) {
                $failed++;
                $errors[] = "Row {$processed}: payment reference {$externalReference} has already been imported.";
                continue;
            }

            $account = $this->resolveAccount($accountReference);

            if (is_string($account)) {
                $failed++;
                $errors[] = "Row {$processed}: {$account}";
                continue;
            }

            $this->payments->recordPayment($account, $amount, [
                'payment_date' => $this->parseDate($record['paid_at'] ?? $record['date'] ?? null)->toDateString(),
                'reference' => $externalReference,
                'method' => 'eft',
                'notes' => trim((string) ($record['description'] ?? 'Imported EFT payment')),
            ]);

            $matched++;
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

    private function stripBom(string $value): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
    }

    private function resolveAccount(string $reference): BillingAccount|string
    {
        $accounts = BillingAccount::query()
            ->active()
            ->where(function ($query) use ($reference): void {
                $query
                    ->where('account_number', $reference)
                    ->orWhere('property_reference', $reference)
                    ->orWhere('owner_email', $reference);
            })
            ->limit(2)
            ->get();

        if ($accounts->count() === 0) {
            return "no active billing account matched {$reference}.";
        }

        if ($accounts->count() > 1) {
            return "account reference {$reference} matched more than one active billing account.";
        }

        return $accounts->first();
    }
}
