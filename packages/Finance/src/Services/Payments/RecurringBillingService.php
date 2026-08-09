<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Models\Payment;
use Packages\Finance\Models\RecurringPayment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RecurringBillingService
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    public function runDue(CarbonInterface $date): int
    {
        $processed = 0;

        RecurringPayment::query()
            ->where('status', RecurringPayment::STATUS_ACTIVE)
            ->whereDate('next_run_on', '<=', $date->toDateString())
            ->chunkById(100, function ($recurringPayments) use (&$processed): void {
                foreach ($recurringPayments as $recurringPayment) {
                    $this->run($recurringPayment);
                    $processed++;
                }
            });

        return $processed;
    }

    public function run(RecurringPayment $recurringPayment): void
    {
        DB::transaction(function () use ($recurringPayment): void {
            $payment = $this->payments->createRecurringPayment($recurringPayment->fresh(['user', 'paymentMethod']));

            $nextRun = match ($recurringPayment->frequency) {
                'weekly' => $recurringPayment->next_run_on->addWeek(),
                'quarterly' => $recurringPayment->next_run_on->addQuarter(),
                'annually', 'yearly' => $recurringPayment->next_run_on->addYear(),
                default => $recurringPayment->next_run_on->addMonthNoOverflow(),
            };

            $recurringPayment->forceFill([
                'status' => $recurringPayment->ends_on && $nextRun->gt($recurringPayment->ends_on)
                    ? RecurringPayment::STATUS_CANCELLED
                    : RecurringPayment::STATUS_ACTIVE,
                'next_run_on' => $nextRun,
                'last_run_at' => now(),
                'failed_attempts' => $payment->status === Payment::STATUS_FAILED
                    ? $recurringPayment->failed_attempts + 1
                    : 0,
            ])->save();
        });
    }
}
