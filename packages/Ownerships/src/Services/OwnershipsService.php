<?php

namespace Packages\Ownerships\Services;

use Packages\Core\Services\BaseService;
use Packages\Core\Services\ServiceResult;
use Packages\Households\Models\Household;
use Packages\Ownerships\Contracts\OwnershipsServiceContract;
use Packages\Ownerships\DTOs\OwnershipsData;
use Packages\Ownerships\Events\OwnershipsEvent;
use Packages\Ownerships\Models\Ownership;
use Packages\Properties\Models\Property;

class OwnershipsService extends BaseService implements OwnershipsServiceContract
{
    public function moduleName(): string
    {
        return 'Ownerships';
    }

    public function create(OwnershipsData $data): ServiceResult
    {
        $ownership = Ownership::create($this->attributes($data));
        $this->syncOwnerHousehold($ownership);

        OwnershipsEvent::dispatch($ownership->id, 'created', $ownership->property_id);

        return $this->result($ownership->load('owner', 'property'), 'Ownership recorded.');
    }

    public function update(Ownership $ownership, OwnershipsData $data): ServiceResult
    {
        $previousOwnerId = $ownership->owner_id;
        $previousPropertyId = $ownership->property_id;

        $ownership->update($this->attributes($data));
        $this->syncOwnerHousehold($ownership);
        $this->syncPreviousOwnerHousehold($previousOwnerId, $previousPropertyId, $ownership);

        OwnershipsEvent::dispatch($ownership->id, 'updated', $ownership->property_id);

        return $this->result($ownership->refresh()->load('owner', 'property'), 'Ownership updated.');
    }

    public function end(Ownership $ownership, ?string $endDate = null): ServiceResult
    {
        $ownership->update(['end_date' => $endDate ?? now()->toDateString()]);
        $this->syncOwnerHousehold($ownership);

        OwnershipsEvent::dispatch($ownership->id, 'ended', $ownership->property_id);

        return $this->result($ownership->refresh()->load('owner', 'property'), 'Ownership ended.');
    }

    public function delete(Ownership $ownership): ServiceResult
    {
        $propertyId = $ownership->property_id;
        $ownershipId = $ownership->id;
        $ownerId = $ownership->owner_id;

        $ownership->delete();
        $this->syncOwnerHouseholdByIds($ownerId, $propertyId);

        OwnershipsEvent::dispatch($ownershipId, 'deleted', $propertyId);

        return $this->result(message: 'Ownership deactivated.');
    }

    public function historyForProperty(int $propertyId): ServiceResult
    {
        return $this->result(
            Ownership::query()
                ->with('owner')
                ->where('property_id', $propertyId)
                ->orderByDesc('start_date')
                ->get(),
        );
    }

    public function list(): ServiceResult
    {
        return $this->result(
            Ownership::query()
                ->with(['owner', 'property'])
                ->orderByDesc('start_date')
                ->get(),
        );
    }

    private function attributes(OwnershipsData $data): array
    {
        return [
            'owner_id' => $data->owner_id,
            'property_id' => $data->property_id,
            'start_date' => $data->start_date,
            'end_date' => $data->end_date,
            'ownership_percentage' => $data->ownership_percentage,
        ];
    }

    private function syncOwnerHousehold(Ownership $ownership): void
    {
        if (! $ownership->owner_id || ! $ownership->property_id) {
            return;
        }

        $this->syncOwnerHouseholdByIds($ownership->owner_id, $ownership->property_id);
    }

    private function syncPreviousOwnerHousehold(int $ownerId, int $propertyId, Ownership $currentOwnership): void
    {
        if ($ownerId === $currentOwnership->owner_id && $propertyId === $currentOwnership->property_id) {
            return;
        }

        $this->syncOwnerHouseholdByIds($ownerId, $propertyId);
    }

    private function syncOwnerHouseholdByIds(int $ownerId, int $propertyId): void
    {
        // Ownership alone never confers membership in a verified household.
        if (\Packages\Occupancy\Models\Occupancy::where('property_id', $propertyId)->whereNotNull('household_role')->exists()
            || \App\Models\ResidentApplication::where('property_id', $propertyId)->where('status', 'approved')->whereNotNull('owner_residence')->exists()) {
            return;
        }
        $household = $this->householdForProperty($propertyId);

        $hasCurrentOwnership = Ownership::query()
            ->where('owner_id', $ownerId)
            ->where('property_id', $propertyId)
            ->whereNull('end_date')
            ->exists();

        if ($hasCurrentOwnership) {
            if ($household->primary_contact_id === null) {
                $household->update(['primary_contact_id' => $ownerId]);
            }

            $household->users()->syncWithoutDetaching([
                $ownerId => ['relationship' => 'owner', 'is_primary' => $household->primary_contact_id === $ownerId],
            ]);

            return;
        }

        $member = $household->users()->whereKey($ownerId)->first();

        if ($member?->pivot?->relationship === 'owner') {
            $household->users()->detach($ownerId);
        }

        if ($household->primary_contact_id === $ownerId) {
            $nextOwnerId = Ownership::query()
                ->where('property_id', $propertyId)
                ->whereNull('end_date')
                ->where('owner_id', '!=', $ownerId)
                ->orderByDesc('ownership_percentage')
                ->value('owner_id');

            $household->update(['primary_contact_id' => $nextOwnerId]);

            if ($nextOwnerId) {
                $household->users()->syncWithoutDetaching([
                    $nextOwnerId => ['relationship' => 'owner', 'is_primary' => true],
                ]);
            }
        }
    }

    private function householdForProperty(int $propertyId): Household
    {
        $household = Household::query()->where('property_id', $propertyId)->first();

        if ($household) {
            return $household;
        }

        $property = Property::query()->find($propertyId);

        return Household::query()->create([
            'property_id' => $propertyId,
            'household_name' => $this->householdName($property),
            'payment_status' => 'current',
            'primary_contact_id' => null,
        ]);
    }

    private function householdName(?Property $property): string
    {
        if (! $property) {
            return 'Property Household';
        }

        return trim("{$property->property_number} {$property->street} Household");
    }
}
