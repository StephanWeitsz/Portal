<?php

namespace Packages\Identity\Events;

use App\Events\DomainEvent;

class IdentityEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}