<?php

namespace Packages\Finance\Services\Billing;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingCharge;
use Packages\Finance\Models\BillingPayment;
use Illuminate\Support\Carbon;

class FinancialSummaryService
{
    public function __construct(private readonly AccountAgingService $agingService)
    {
    }

    public function summary(?Carbon $periodStart = null, ?Carbon $periodEnd = null, bool $includeAging = true): array
    {
        $periodStart ??= now()->startOfMonth();
        $periodEnd ??= now()->endOfMonth();
        $charges = BillingCharge::query()->whereBetween('charge_date', [$periodStart->toDateString(), $periodEnd->toDateString()]);
        $payments = BillingPayment::query()->whereBetween('payment_date', [$periodStart->toDateString(), $periodEnd->toDateString()]);

        return [
            'period' => ['start' => $periodStart->toDateString(), 'end' => $periodEnd->toDateString()],
            'accounts' => ['active' => BillingAccount::query()->active()->count(), 'total' => BillingAccount::query()->count()],
            'levies' => round((float) (clone $charges)->where('type', 'levy')->sum('amount'), 2),
            'special_levies' => round((float) (clone $charges)->where('type', 'special_levy')->sum('amount'), 2),
            'penalties' => round((float) (clone $charges)->where('type', 'penalty')->sum('amount'), 2),
            'interest' => round((float) (clone $charges)->where('type', 'interest')->sum('amount'), 2),
            'charges_total' => round((float) $charges->sum('amount'), 2),
            'payments_total' => round((float) $payments->sum('amount'), 2),
            'outstanding_total' => round((float) BillingCharge::query()->where('balance', '>', 0)->sum('balance'), 2),
            'aging' => $includeAging ? $this->agingService->portfolioAging($periodEnd->copy()->startOfDay()) : [],
        ];
    }
}
