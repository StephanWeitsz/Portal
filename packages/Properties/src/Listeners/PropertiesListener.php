<?php

namespace Packages\Properties\Listeners;

use Packages\Occupancy\Events\OccupancyEvent;
use Packages\Occupancy\Models\Occupancy;
use Packages\Ownerships\Events\OwnershipsEvent;
use Packages\Ownerships\Models\Ownership;
use Packages\Properties\Events\PropertiesEvent;
use Packages\Properties\Models\Property;

class PropertiesListener
{
    public function handle(object $event): void
    {
        if ($event instanceof PropertiesEvent) {
            return;
        }

        if (($event instanceof OwnershipsEvent || $event instanceof OccupancyEvent) && $event->propertyId !== null) {
            $this->syncPropertyStatus($event->propertyId);
        }
    }

    private function syncPropertyStatus(int $propertyId): void
    {
        $property = Property::find($propertyId);

        if (! $property) {
            return;
        }

        $hasCurrentOccupancy = Occupancy::query()
            ->where('property_id', $propertyId)
            ->whereNull('end_date')
            ->exists();

        $hasCurrentOwnership = Ownership::query()
            ->where('property_id', $propertyId)
            ->whereNull('end_date')
            ->exists();

        $property->updateQuietly([
            'status' => $hasCurrentOccupancy ? 'occupied' : ($hasCurrentOwnership ? 'owned' : 'vacant'),
        ]);
    }
}
