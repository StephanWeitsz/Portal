<?php

namespace Packages\Finance\Services\Billing;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingCharge;
use Illuminate\Support\Carbon;

class PenaltyAndInterestService
{
    public function applyPenalties(float $amount, ?Carbon $asOf = null, int $graceDays = 0): int
    {
        $asOf ??= now();
        $created = 0;

        BillingAccount::query()->active()
            ->whereHas('charges', fn ($query) => $query->where('balance', '>', 0)->whereDate('due_date', '<', $asOf->copy()->subDays($graceDays)->toDateString()))
            ->chunkById(100, function ($accounts) use ($amount, $asOf, &$created) {
                foreach ($accounts as $account) {
                    $alreadyApplied = BillingCharge::query()
                        ->where('billing_account_id', $account->id)
                        ->where('type', 'penalty')
                        ->whereDate('charge_date', $asOf->toDateString())
                        ->exists();

                    if ($alreadyApplied) {
                        continue;
                    }

                    BillingCharge::create([
                        'billing_account_id' => $account->id,
                        'type' => 'penalty',
                        'description' => 'Late payment penalty',
                        'charge_date' => $asOf->toDateString(),
                        'due_date' => $asOf->copy()->addDays(7)->toDateString(),
                        'amount' => $amount,
                        'balance' => $amount,
                    ]);
                    $created++;
                }
            });

        return $created;
    }

    public function applyInterest(float $monthlyRatePercent, ?Carbon $asOf = null, int $graceDays = 0): int
    {
        $asOf ??= now();
        $created = 0;

        BillingAccount::query()->active()
            ->whereHas('charges', fn ($query) => $query->where('balance', '>', 0)->whereDate('due_date', '<', $asOf->copy()->subDays($graceDays)->toDateString()))
            ->chunkById(100, function ($accounts) use ($monthlyRatePercent, $asOf, &$created) {
                foreach ($accounts as $account) {
                    $balance = (float) $account->charges()->where('balance', '>', 0)->whereDate('due_date', '<', $asOf->toDateString())->sum('balance');
                    $interest = round($balance * ($monthlyRatePercent / 100), 2);

                    if ($interest <= 0) {
                        continue;
                    }

                    BillingCharge::create([
                        'billing_account_id' => $account->id,
                        'type' => 'interest',
                        'description' => 'Interest on overdue balance',
                        'charge_date' => $asOf->toDateString(),
                        'due_date' => $asOf->copy()->addDays(7)->toDateString(),
                        'amount' => $interest,
                        'balance' => $interest,
                        'metadata' => ['rate_percent' => $monthlyRatePercent, 'base_balance' => $balance],
                    ]);
                    $created++;
                }
            });

        return $created;
    }
}
