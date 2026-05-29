<?php

namespace Packages\Notifications\Events;

use App\Events\DomainEvent;

class NotificationsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}