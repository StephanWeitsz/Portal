<?php

namespace Packages\Finance\Services\Billing;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingPayment;
use Illuminate\Support\Facades\DB;

class PaymentAllocationService
{
    public function recordPayment(BillingAccount $account, float $amount, array $attributes = []): BillingPayment
    {
        return DB::transaction(function () use ($account, $amount, $attributes) {
            $remaining = round($amount, 2);
            $allocations = [];

            $charges = $account->charges()
                ->where('balance', '>', 0)
                ->orderByRaw('due_date is null, due_date asc')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($charges as $charge) {
                if ($remaining <= 0) {
                    break;
                }

                $applied = min($remaining, (float) $charge->balance);
                $charge->balance = round((float) $charge->balance - $applied, 2);
                $charge->status = $charge->balance <= 0 ? 'paid' : 'open';
                $charge->save();
                $allocations[] = ['billing_charge_id' => $charge->id, 'amount' => (float) round($applied, 2)];
                $remaining = round($remaining - $applied, 2);
            }

            return BillingPayment::create([
                'billing_account_id' => $account->id,
                'payment_date' => $attributes['payment_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'reference' => $attributes['reference'] ?? null,
                'method' => $attributes['method'] ?? null,
                'notes' => $attributes['notes'] ?? null,
                'allocations' => $allocations,
            ]);
        });
    }
}
