<?php

namespace Packages\Finance\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class FinanceData extends DataTransferObject
{
    public function __construct(
        public ?string $periodStart = null,
        public ?string $periodEnd = null,
        public ?int $activeAccounts = null,
        public ?float $chargesTotal = null,
        public ?float $paymentsTotal = null,
        public ?float $outstandingTotal = null,
    ) {
    }
}
