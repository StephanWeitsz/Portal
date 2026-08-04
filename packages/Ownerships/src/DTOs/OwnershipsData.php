<?php

namespace Packages\Ownerships\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class OwnershipsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
        public ?int $owner_id = null,
        public ?int $property_id = null,
        public ?string $start_date = null,
        public ?string $end_date = null,
        public float $ownership_percentage = 100,
    ) {}
}
