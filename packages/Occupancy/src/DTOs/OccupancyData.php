<?php

namespace Packages\Occupancy\DTOs;

use App\DTOs\DataTransferObject;

readonly class OccupancyData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}