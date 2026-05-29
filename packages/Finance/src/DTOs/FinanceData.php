<?php

namespace Packages\Finance\DTOs;

use App\DTOs\DataTransferObject;

readonly class FinanceData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}