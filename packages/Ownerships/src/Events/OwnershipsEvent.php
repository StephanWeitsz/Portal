<?php

namespace Packages\Ownerships\Events;

use Packages\Core\Events\DomainEvent;

class OwnershipsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
        public readonly string $action = 'updated',
        public readonly ?int $propertyId = null,
    ) {}
}
