<?php

namespace Packages\Finance\Services\Billing;

use Packages\Finance\Models\BillingAccount;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class AccountAgingService
{
    public function agingForAccount(BillingAccount $account, ?CarbonInterface $asOf = null): array
    {
        $asOf ??= now();
        $buckets = ['current' => 0.0, 'days_30' => 0.0, 'days_60' => 0.0, 'days_90' => 0.0, 'days_120_plus' => 0.0, 'total' => 0.0];

        $account->charges()->where('balance', '>', 0)->get()->each(function ($charge) use (&$buckets, $asOf) {
            $dueDate = $charge->due_date ? Carbon::parse($charge->due_date) : $asOf;
            $age = max(0, $dueDate->diffInDays($asOf, false));
            $amount = (float) $charge->balance;
            $bucket = match (true) {
                $age <= 0 => 'current',
                $age <= 30 => 'days_30',
                $age <= 60 => 'days_60',
                $age <= 90 => 'days_90',
                default => 'days_120_plus',
            };
            $buckets[$bucket] = round($buckets[$bucket] + $amount, 2);
            $buckets['total'] = round($buckets['total'] + $amount, 2);
        });

        return $buckets;
    }

    public function portfolioAging(?CarbonInterface $asOf = null): array
    {
        $totals = ['current' => 0.0, 'days_30' => 0.0, 'days_60' => 0.0, 'days_90' => 0.0, 'days_120_plus' => 0.0, 'total' => 0.0];

        BillingAccount::query()->active()->chunkById(100, function ($accounts) use (&$totals, $asOf) {
            foreach ($accounts as $account) {
                foreach ($this->agingForAccount($account, $asOf) as $bucket => $amount) {
                    $totals[$bucket] = round($totals[$bucket] + $amount, 2);
                }
            }
        });

        return $totals;
    }
}
