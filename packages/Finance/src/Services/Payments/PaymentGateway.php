<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Models\Payment;
use Packages\Finance\Models\PaymentMethod;

interface PaymentGateway
{
    public function charge(Payment $payment, ?PaymentMethod $paymentMethod = null): PaymentGatewayResult;

    public function verifyWebhook(array $payload, ?string $signature = null): bool;
}
