<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\PaymentMethod;

class ManualPaymentGateway implements PaymentGateway
{
    public function charge(Payment $payment, ?PaymentMethod $paymentMethod = null): PaymentGatewayResult
    {
        return new PaymentGatewayResult(
            successful: true,
            externalReference: $payment->external_reference ?: $payment->reference,
            metadata: ['gateway' => 'manual'],
        );
    }

    public function verifyWebhook(array $payload, ?string $signature = null): bool
    {
        return true;
    }
}
