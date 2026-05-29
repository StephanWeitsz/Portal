<?php

namespace Packages\Occupancy\Listeners;

use Packages\Occupancy\Events\OccupancyEvent;

class OccupancyListener
{
    public function handle(OccupancyEvent $event): void
    {
        // Occupancy projections and notifications can subscribe here.
    }
}
