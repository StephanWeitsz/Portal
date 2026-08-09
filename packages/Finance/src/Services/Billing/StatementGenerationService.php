<?php

namespace Packages\Finance\Services\Billing;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingStatement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StatementGenerationService
{
    public function __construct(private readonly AccountAgingService $agingService, private readonly StatementPdfService $pdfService)
    {
    }

    public function generateForPeriod(Carbon|string $periodStart, Carbon|string $periodEnd, bool $renderPdf = true): int
    {
        $start = Carbon::parse($periodStart)->startOfDay();
        $end = Carbon::parse($periodEnd)->endOfDay();
        $created = 0;

        BillingAccount::query()->active()->orderBy('id')->chunkById(100, function ($accounts) use ($start, $end, $renderPdf, &$created) {
            foreach ($accounts as $account) {
                $statement = $this->generateForAccount($account, $start, $end, $renderPdf);
                $created += $statement->wasRecentlyCreated ? 1 : 0;
            }
        });

        return $created;
    }

    public function generateForAccount(BillingAccount $account, Carbon $periodStart, Carbon $periodEnd, bool $renderPdf = true): BillingStatement
    {
        return DB::transaction(function () use ($account, $periodStart, $periodEnd, $renderPdf) {
            $charges = $account->charges()->whereBetween('charge_date', [$periodStart->toDateString(), $periodEnd->toDateString()])->orderBy('charge_date')->get();
            $payments = $account->payments()->whereBetween('payment_date', [$periodStart->toDateString(), $periodEnd->toDateString()])->orderBy('payment_date')->get();
            $openingBalance = $this->openingBalance($account, $periodStart);
            $chargesTotal = round((float) $charges->sum('amount'), 2);
            $paymentsTotal = round((float) $payments->sum('amount'), 2);
            $closingBalance = round($openingBalance + $chargesTotal - $paymentsTotal, 2);

            $statement = BillingStatement::updateOrCreate(
                ['billing_account_id' => $account->id, 'period_start' => $periodStart->toDateString(), 'period_end' => $periodEnd->toDateString()],
                [
                    'statement_number' => $this->statementNumber($account, $periodEnd),
                    'opening_balance' => $openingBalance,
                    'charges_total' => $chargesTotal,
                    'payments_total' => $paymentsTotal,
                    'closing_balance' => $closingBalance,
                    'aging' => $this->agingService->agingForAccount($account, $periodEnd->copy()->startOfDay()),
                    'transactions' => $this->transactions($charges, $payments),
                    'generated_at' => now(),
                ]
            );

            if ($renderPdf) {
                $statement->update(['pdf_path' => $this->pdfService->render($statement->fresh('account'))]);
            }

            return $statement->fresh('account');
        });
    }

    private function openingBalance(BillingAccount $account, Carbon $periodStart): float
    {
        $charges = (float) $account->charges()->whereDate('charge_date', '<', $periodStart->toDateString())->sum('amount');
        $payments = (float) $account->payments()->whereDate('payment_date', '<', $periodStart->toDateString())->sum('amount');

        return round((float) $account->opening_balance + $charges - $payments, 2);
    }

    private function transactions(Collection $charges, Collection $payments): array
    {
        return $charges
            ->map(fn ($charge) => ['date' => $charge->charge_date->toDateString(), 'type' => $charge->type, 'description' => $charge->description, 'debit' => (float) $charge->amount, 'credit' => 0.0])
            ->merge($payments->map(fn ($payment) => ['date' => $payment->payment_date->toDateString(), 'type' => 'payment', 'description' => $payment->reference ? 'Payment '.$payment->reference : 'Payment received', 'debit' => 0.0, 'credit' => (float) $payment->amount]))
            ->sortBy('date')
            ->values()
            ->all();
    }

    private function statementNumber(BillingAccount $account, Carbon $periodEnd): string
    {
        return 'STMT-'.$periodEnd->format('Ym').'-'.$account->account_number;
    }
}
