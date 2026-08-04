<?php

namespace Packages\Finance\DTOs;

use Packages\Core\DTOs\DataTransferObject;
use Carbon\CarbonInterface;

readonly class BillingPaymentData extends DataTransferObject
{
    public function __construct(
        public int $billingAccountId,
        public string|int|float $amount,
        public CarbonInterface|string|null $paymentDate = null,
        public ?string $reference = null,
        public ?string $method = null,
        public ?string $notes = null,
    ) {
    }

    public function attributes(): array
    {
        return [
            'payment_date' => $this->paymentDate,
            'reference' => $this->reference,
            'method' => $this->method,
            'notes' => $this->notes,
        ];
    }
}
