<?php

namespace Packages\Occupancy\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class OccupancyData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
        public ?int $occupant_id = null,
        public ?int $resident_id = null,
        public ?int $property_id = null,
        public ?string $start_date = null,
        public ?string $end_date = null,
        public string $status = 'tenant',
    ) {}
}
