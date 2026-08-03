<?php

namespace App\Services\Payments;

class PaymentGatewayResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $externalReference = null,
        public readonly ?string $failureCode = null,
        public readonly ?string $failureMessage = null,
        public readonly array $metadata = [],
    ) {
    }
}
