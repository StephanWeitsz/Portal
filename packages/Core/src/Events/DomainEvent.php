<?php

namespace Packages\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

abstract class DomainEvent
{
    use Dispatchable;
    use SerializesModels;

    public function occurredAt(): string
    {
        return now()->toISOString();
    }
}