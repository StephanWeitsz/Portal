<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\PaymentMethod;

interface PaymentGateway
{
    public function charge(Payment $payment, ?PaymentMethod $paymentMethod = null): PaymentGatewayResult;

    public function verifyWebhook(array $payload, ?string $signature = null): bool;
}
