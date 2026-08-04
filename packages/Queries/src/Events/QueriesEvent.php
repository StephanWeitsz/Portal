<?php

namespace Packages\Queries\Events;

use Packages\Core\Events\DomainEvent;

class QueriesEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}