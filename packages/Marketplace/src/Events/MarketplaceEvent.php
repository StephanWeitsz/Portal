<?php

namespace Packages\Marketplace\Events;

use Packages\Core\Events\DomainEvent;

class MarketplaceEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {}
}
