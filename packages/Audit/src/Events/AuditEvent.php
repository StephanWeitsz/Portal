<?php

namespace Packages\Audit\Events;

use App\Events\DomainEvent;

class AuditEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}