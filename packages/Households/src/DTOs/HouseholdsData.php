<?php

namespace Packages\Households\DTOs;

use App\DTOs\DataTransferObject;

readonly class HouseholdsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}