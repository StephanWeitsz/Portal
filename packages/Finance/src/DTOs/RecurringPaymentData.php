<?php

namespace Packages\Finance\DTOs;

use Packages\Core\DTOs\DataTransferObject;
use Carbon\CarbonInterface;

readonly class RecurringPaymentData extends DataTransferObject
{
    public function __construct(
        public int $userId,
        public int $paymentMethodId,
        public string|int|float $amount,
        public string $frequency = 'monthly',
        public CarbonInterface|string|null $startsOn = null,
        public CarbonInterface|string|null $nextRunOn = null,
        public CarbonInterface|string|null $endsOn = null,
        public string $currency = 'ZAR',
        public array $metadata = [],
    ) {
    }
}
