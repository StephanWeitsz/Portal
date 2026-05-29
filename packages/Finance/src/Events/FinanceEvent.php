<?php

namespace Packages\Finance\Events;

use App\Events\DomainEvent;

class FinanceEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}