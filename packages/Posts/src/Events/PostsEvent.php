<?php

namespace Packages\Posts\Events;

use Packages\Core\Events\DomainEvent;

class PostsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}