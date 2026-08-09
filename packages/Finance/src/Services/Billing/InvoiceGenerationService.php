<?php

namespace Packages\Finance\Services\Billing;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingCycle;
use Packages\Finance\Models\BillingInvoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceGenerationService
{
    public function generateForCycle(BillingCycle $cycle): int
    {
        $created = 0;

        BillingAccount::query()
            ->whereHas('charges', fn ($query) => $query->where('billing_cycle_id', $cycle->id))
            ->orderBy('id')
            ->chunkById(100, function ($accounts) use ($cycle, &$created) {
                foreach ($accounts as $account) {
                    if ($cycle !== null && $account->invoices()->where('billing_cycle_id', $cycle->id)->exists()) {
                        continue;
                    }

                    $charges = $account->charges()->where('billing_cycle_id', $cycle->id)->where('status', 'open')->get();

                    if ($charges->isEmpty()) {
                        continue;
                    }

                    $this->createInvoice($account, $cycle, $charges);
                    $created++;
                }
            });

        return $created;
    }

    public function createInvoice(BillingAccount $account, ?BillingCycle $cycle, Collection $charges): BillingInvoice
    {
        return DB::transaction(function () use ($account, $cycle, $charges) {
            $total = round((float) $charges->sum('amount'), 2);
            $dueDate = $cycle?->due_date ? Carbon::parse($cycle->due_date) : Carbon::parse($charges->max('due_date') ?: now());

            $invoice = BillingInvoice::create([
                'invoice_number' => $this->nextInvoiceNumber(),
                'billing_account_id' => $account->id,
                'billing_cycle_id' => $cycle?->id,
                'issue_date' => now()->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'subtotal' => $total,
                'total' => $total,
                'balance' => $total,
                'status' => 'issued',
            ]);

            foreach ($charges as $charge) {
                $invoice->lines()->create([
                    'billing_charge_id' => $charge->id,
                    'type' => $charge->type,
                    'description' => $charge->description,
                    'quantity' => 1,
                    'unit_price' => $charge->amount,
                    'amount' => $charge->amount,
                ]);
            }

            return $invoice->load('lines', 'account', 'cycle');
        });
    }

    private function nextInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';
        $next = BillingInvoice::query()->where('invoice_number', 'like', $prefix.'%')->lockForUpdate()->count() + 1;

        return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
