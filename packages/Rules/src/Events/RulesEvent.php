<?php

namespace Packages\Rules\Events;

use Packages\Core\Events\DomainEvent;

class RulesEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}