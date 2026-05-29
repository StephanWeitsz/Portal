<?php

namespace Packages\Ownerships\Listeners;

use Packages\Ownerships\Events\OwnershipsEvent;

class OwnershipsListener
{
    public function handle(OwnershipsEvent $event): void
    {
        // Ownership projections and notifications can subscribe here.
    }
}
