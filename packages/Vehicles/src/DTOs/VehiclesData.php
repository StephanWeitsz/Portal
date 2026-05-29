<?php

namespace Packages\Vehicles\DTOs;

use App\DTOs\DataTransferObject;

readonly class VehiclesData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}