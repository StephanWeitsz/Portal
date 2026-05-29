<?php

namespace Packages\Marketplace\DTOs;

use App\DTOs\DataTransferObject;

readonly class MarketplaceData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}