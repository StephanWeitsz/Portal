<?php

namespace Packages\Identity\Events;

use Packages\Core\Events\DomainEvent;

class IdentityEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}