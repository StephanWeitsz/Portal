<?php

namespace Packages\Finance\Services\Billing;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingCharge;
use Packages\Finance\Models\BillingCycle;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BillingCycleService
{
    public function preview(string $start, string $end, ?float $override): array
    {
        $cycle = BillingCycle::query()->where('type', 'monthly')
            ->whereDate('period_start', Carbon::parse($start)->startOfMonth())
            ->whereDate('period_end', $end)->first();
        $fixed = $cycle && ($cycle->charges()->exists() || $cycle->invoices()->exists());
        if ($fixed) {
            $override = $cycle->levy_amount;
        }

        $accounts = BillingAccount::query()->active();
        $active = $accounts->count();
        if ($cycle) {
            $accounts->whereDoesntHave('charges', fn ($q) => $q
                ->where('billing_cycle_id', $cycle->id)->where('type', 'levy'));
        }
        $remaining = $accounts->count();
        if (! $override) {
            $accounts->where('monthly_levy_amount', '>', 0);
        }
        $count = $accounts->count();
        $total = $override ? $count * $override : $accounts->sum('monthly_levy_amount');

        return [
            'count' => $count, 'total' => $total, 'active' => $active,
            'billed' => $active - $remaining, 'missing' => $remaining - $count,
            'fixed' => $fixed, 'override' => $override, 'due' => $cycle?->due_date->toDateString(),
        ];
    }

    public function createMonthlyCycle(CarbonInterface|string $periodStart, ?CarbonInterface $periodEnd = null, ?CarbonInterface $dueDate = null, ?float $defaultLevyAmount = null, array $metadata = []): BillingCycle
    {
        $start = Carbon::parse($periodStart)->startOfMonth();
        $end = $periodEnd ? Carbon::parse($periodEnd) : $start->copy()->endOfMonth();
        $due = $dueDate ? Carbon::parse($dueDate) : $end->copy()->addDays(7);

        $cycle = BillingCycle::query()
            ->where('type', 'monthly')
            ->whereDate('period_start', $start->toDateString())
            ->whereDate('period_end', $end->toDateString())
            ->lockForUpdate()
            ->first();

        if ($cycle !== null) {
            if (! $cycle->charges()->exists() && ! $cycle->invoices()->exists()) {
                $cycle->update(['due_date' => $due->toDateString(), 'levy_amount' => $defaultLevyAmount]);
            }

            return $cycle;
        }

        return BillingCycle::query()->create([
            'type' => 'monthly',
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'name' => $start->format('F Y').' Monthly Levies',
            'due_date' => $due->toDateString(),
            'levy_amount' => $defaultLevyAmount,
            'metadata' => $metadata,
        ]);
    }

    public function generateMonthlyLevies(BillingCycle $cycle): int
    {
        return DB::transaction(function () use ($cycle) {
            $cycle->update(['status' => 'running']);
            $created = 0;

            BillingAccount::query()->active()
                ->whereDoesntHave('charges', fn ($q) => $q->where('billing_cycle_id', $cycle->id)->where('type', 'levy'))
                ->orderBy('id')->chunkById(100, function ($accounts) use ($cycle, &$created) {
                foreach ($accounts as $account) {
                    $amount = (float) ($cycle->levy_amount ?: $account->monthly_levy_amount);

                    if ($amount <= 0) {
                        continue;
                    }

                    BillingCharge::create([
                        'billing_account_id' => $account->id,
                        'billing_cycle_id' => $cycle->id,
                        'type' => 'levy',
                        'description' => $cycle->name,
                        'charge_date' => $cycle->period_start,
                        'due_date' => $cycle->due_date,
                        'amount' => $amount,
                        'balance' => $amount,
                    ]);

                    $created++;
                }
            });

            $cycle->update(['status' => 'posted', 'generated_at' => now(), 'posted_at' => now()]);

            return $created;
        });
    }

    public function createSpecialLevy(string $name, CarbonInterface|string $chargeDate, CarbonInterface|string $dueDate, float $amount, ?array $accountIds = null, array $metadata = []): BillingCycle
    {
        $chargeDate = Carbon::parse($chargeDate);
        $dueDate = Carbon::parse($dueDate);

        return DB::transaction(function () use ($name, $chargeDate, $dueDate, $amount, $accountIds, $metadata) {
            $cycle = BillingCycle::create([
                'name' => $name,
                'type' => 'special',
                'period_start' => $chargeDate->toDateString(),
                'period_end' => $dueDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'status' => 'posted',
                'levy_amount' => $amount,
                'generated_at' => now(),
                'posted_at' => now(),
                'metadata' => $metadata,
            ]);

            BillingAccount::query()
                ->active()
                ->when($accountIds, fn ($query) => $query->whereIn('id', $accountIds))
                ->orderBy('id')
                ->chunkById(100, function ($accounts) use ($cycle, $chargeDate, $dueDate, $amount, $name) {
                    foreach ($accounts as $account) {
                        BillingCharge::create([
                            'billing_account_id' => $account->id,
                            'billing_cycle_id' => $cycle->id,
                            'type' => 'special_levy',
                            'description' => $name,
                            'charge_date' => $chargeDate->toDateString(),
                            'due_date' => $dueDate->toDateString(),
                            'amount' => $amount,
                            'balance' => $amount,
                        ]);
                    }
                });

            return $cycle;
        });
    }
}
