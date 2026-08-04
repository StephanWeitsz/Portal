<?php

namespace Packages\Documents\Events;

use Packages\Core\Events\DomainEvent;

class DocumentsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}