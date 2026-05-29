<?php

namespace Packages\Ownerships\Events;

use App\Events\DomainEvent;

class OwnershipsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}