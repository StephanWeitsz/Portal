<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Models\Payment;
use Packages\Finance\Models\PaymentMethod;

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
