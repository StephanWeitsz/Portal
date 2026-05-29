<?php

namespace Packages\Vehicles\Events;

use App\Events\DomainEvent;

class VehiclesEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}