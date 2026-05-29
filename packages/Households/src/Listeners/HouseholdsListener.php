<?php

namespace Packages\Households\Listeners;

use Packages\Households\Events\HouseholdsEvent;

class HouseholdsListener
{
    public function handle(HouseholdsEvent $event): void
    {
        // Household projections and notifications can subscribe here.
    }
}
