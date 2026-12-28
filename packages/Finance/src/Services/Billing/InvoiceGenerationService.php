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
            ->whereDoesntHave('invoices', fn ($query) => $query->where('billing_cycle_id', $cycle->id))
            ->withWhereHas('charges', fn ($query) => $query->where('billing_cycle_id', $cycle->id)->where('status', 'open'))
            ->orderBy('id')
            ->chunkById(100, function ($accounts) use ($cycle, &$created) {
                foreach ($accounts as $account) {
                    $this->createInvoice($account, $cycle, $account->charges, false);
                    $created++;
                }
            });

        return $created;
    }

    public function createInvoice(BillingAccount $account, ?BillingCycle $cycle, Collection $charges, bool $loadRelations = true): BillingInvoice
    {
        return DB::transaction(function () use ($account, $cycle, $charges, $loadRelations) {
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

            return $loadRelations ? $invoice->load('lines', 'account', 'cycle') : $invoice;
        });
    }

    private function nextInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';
        $last = BillingInvoice::query()->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')->lockForUpdate()->value('invoice_number');
        $next = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
