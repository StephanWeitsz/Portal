<?php

namespace Packages\Incidents\Events;

use App\Events\DomainEvent;

class IncidentsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}