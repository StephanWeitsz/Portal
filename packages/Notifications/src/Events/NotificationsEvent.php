<?php

namespace Packages\Notifications\Events;

use Packages\Core\Events\DomainEvent;

class NotificationsEvent extends DomainEvent
{
    public function __construct(
        public readonly ?int $aggregateId = null,
    ) {
    }
}