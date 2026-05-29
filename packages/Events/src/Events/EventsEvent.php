<?php

namespace Packages\Events\Events;

use App\Events\DomainEvent;

class EventsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}