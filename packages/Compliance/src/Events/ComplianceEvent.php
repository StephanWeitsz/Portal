<?php

namespace Packages\Compliance\Events;

use App\Events\DomainEvent;

class ComplianceEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}