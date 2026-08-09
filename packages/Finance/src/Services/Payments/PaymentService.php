<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Jobs\GeneratePaymentReceipt;
use Packages\Finance\Models\Payment;
use Packages\Finance\Models\PaymentMethod;
use Packages\Finance\Models\RecurringPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private readonly PaymentGateway $gateway)
    {
    }

    public function createOnceOffPayment(User $user, float $amount, ?PaymentMethod $paymentMethod = null, array $metadata = []): Payment
    {
        return $this->charge($user, $amount, Payment::TYPE_ONCE_OFF, $paymentMethod, $metadata);
    }

    public function createRecurringPayment(RecurringPayment $recurringPayment): Payment
    {
        return $this->charge(
            $recurringPayment->user,
            (float) $recurringPayment->amount,
            Payment::TYPE_RECURRING,
            $recurringPayment->paymentMethod,
            ['recurring_payment_id' => $recurringPayment->id] + ($recurringPayment->metadata ?: []),
        );
    }

    public function markPaid(Payment $payment, ?string $externalReference = null, array $metadata = []): Payment
    {
        $payment->forceFill([
            'external_reference' => $externalReference ?: $payment->external_reference,
            'status' => Payment::STATUS_UNALLOCATED,
            'paid_at' => now(),
            'failed_at' => null,
            'failure_code' => null,
            'failure_message' => null,
            'metadata' => array_replace($payment->metadata ?: [], $metadata),
        ])->save();

        GeneratePaymentReceipt::dispatch($payment);

        return $payment;
    }

    public function markFailed(Payment $payment, ?string $code, ?string $message, array $metadata = []): Payment
    {
        $payment->forceFill([
            'status' => Payment::STATUS_FAILED,
            'failed_at' => now(),
            'failure_code' => $code,
            'failure_message' => $message,
            'metadata' => array_replace($payment->metadata ?: [], $metadata),
        ])->save();

        return $payment;
    }

    private function charge(User $user, float $amount, string $type, ?PaymentMethod $paymentMethod, array $metadata): Payment
    {
        return DB::transaction(function () use ($user, $amount, $type, $paymentMethod, $metadata): Payment {
            $payment = Payment::create([
                'user_id' => $user->id,
                'payment_method_id' => $paymentMethod?->id,
                'reference' => 'PAY-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6)),
                'provider' => $paymentMethod?->provider ?: 'manual',
                'type' => $type,
                'status' => Payment::STATUS_PROCESSING,
                'amount' => $amount,
                'currency' => $metadata['currency'] ?? 'ZAR',
                'metadata' => $metadata,
            ]);

            $result = $this->gateway->charge($payment, $paymentMethod);

            return $result->successful
                ? $this->markPaid($payment, $result->externalReference, $result->metadata)
                : $this->markFailed($payment, $result->failureCode, $result->failureMessage, $result->metadata);
        });
    }
}
