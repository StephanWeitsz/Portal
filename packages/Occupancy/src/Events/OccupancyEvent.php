<?php

namespace Packages\Occupancy\Events;

use App\Events\DomainEvent;

class OccupancyEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}