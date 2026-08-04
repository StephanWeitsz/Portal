<?php

namespace Packages\Incidents\Events;

use Packages\Core\Events\DomainEvent;

class IncidentsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}