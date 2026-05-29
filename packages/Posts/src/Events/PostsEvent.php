<?php

namespace Packages\Posts\Events;

use App\Events\DomainEvent;

class PostsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}