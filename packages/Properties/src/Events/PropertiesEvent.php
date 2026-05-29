<?php

namespace Packages\Properties\Events;

use App\Events\DomainEvent;

class PropertiesEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
        public readonly string $action = 'updated',
    ) {}
}
