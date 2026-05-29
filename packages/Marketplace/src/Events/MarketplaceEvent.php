<?php

namespace Packages\Marketplace\Events;

use App\Events\DomainEvent;

class MarketplaceEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}