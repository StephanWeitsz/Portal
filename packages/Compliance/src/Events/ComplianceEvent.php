<?php

namespace Packages\Compliance\Events;

use Packages\Core\Events\DomainEvent;

class ComplianceEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}