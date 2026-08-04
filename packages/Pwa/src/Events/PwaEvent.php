<?php

namespace Packages\Pwa\Events;

use Packages\Core\Events\DomainEvent;

class PwaEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}