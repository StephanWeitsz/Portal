<?php

namespace Packages\Committee\Events;

use App\Events\DomainEvent;

class CommitteeEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}