<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReconciliationService
{
    public function reconcile(Payment $payment): Payment
    {
        $metadata = $payment->metadata ?: [];
        $accountReference = $metadata['account_reference'] ?? data_get($metadata, 'row.account_reference');

        if ($accountReference === null) {
            return $payment;
        }

        $user = User::query()
            ->where('id', $accountReference)
            ->orWhere('email', $accountReference)
            ->first();

        if ($user === null) {
            return $payment;
        }

        $payment->forceFill(['user_id' => $user->id])->save();

        return $this->allocate($payment, $payment, (float) $payment->amount, null, 'Auto-reconciled EFT payment');
    }

    public function allocate(Payment $payment, Model $allocatable, float $amount, ?User $allocatedBy = null, ?string $notes = null): Payment
    {
        return DB::transaction(function () use ($payment, $allocatable, $amount, $allocatedBy, $notes): Payment {
            $remaining = (float) $payment->amount - (float) $payment->allocated_amount;
            $allocationAmount = min($amount, $remaining);

            if ($allocationAmount <= 0) {
                return $payment;
            }

            $payment->allocations()->create([
                'allocatable_type' => $allocatable->getMorphClass(),
                'allocatable_id' => $allocatable->getKey(),
                'amount' => $allocationAmount,
                'allocated_by' => $allocatedBy?->id,
                'notes' => $notes,
                'allocated_at' => now(),
            ]);

            $allocated = (float) $payment->allocated_amount + $allocationAmount;

            $payment->forceFill([
                'allocated_amount' => $allocated,
                'status' => $allocated >= (float) $payment->amount
                    ? Payment::STATUS_PAID
                    : Payment::STATUS_PARTIALLY_ALLOCATED,
            ])->save();

            return $payment;
        });
    }

    public function reverse(Payment $payment, User $reversedBy, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $reversedBy, $reason): Payment {
            $payment->allocations()->delete();

            $payment->forceFill([
                'status' => Payment::STATUS_REVERSED,
                'allocated_amount' => 0,
                'reversed_at' => now(),
                'metadata' => array_replace($payment->metadata ?: [], [
                    'reversal' => [
                        'reversed_by' => $reversedBy->id,
                        'reason' => $reason,
                        'reversed_at' => now()->toISOString(),
                    ],
                ]),
            ])->save();

            return $payment;
        });
    }
}
