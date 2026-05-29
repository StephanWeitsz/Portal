<?php

namespace Packages\Households\Events;

use App\Events\DomainEvent;

class HouseholdsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
        public readonly string $action = 'updated',
    ) {}
}
