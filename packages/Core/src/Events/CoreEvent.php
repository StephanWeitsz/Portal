<?php

namespace Packages\Core\Events;

use App\Events\DomainEvent;

class CoreEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}