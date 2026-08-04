<?php

namespace Packages\Occupancy\Events;

use Packages\Core\Events\DomainEvent;

class OccupancyEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
        public readonly string $action = 'updated',
        public readonly ?int $propertyId = null,
    ) {}
}
