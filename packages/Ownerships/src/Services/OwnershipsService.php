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
        $this->ensureHouseholdExistsForProperty($ownership);

        OwnershipsEvent::dispatch($ownership->id, 'created', $ownership->property_id);

        return $this->result($ownership->load('owner', 'property'), 'Ownership recorded.');
    }

    public function update(Ownership $ownership, OwnershipsData $data): ServiceResult
    {
        $ownership->update($this->attributes($data));
        $this->ensureHouseholdExistsForProperty($ownership);

        OwnershipsEvent::dispatch($ownership->id, 'updated', $ownership->property_id);

        return $this->result($ownership->refresh()->load('owner', 'property'), 'Ownership updated.');
    }

    public function end(Ownership $ownership, ?string $endDate = null): ServiceResult
    {
        $ownership->update(['end_date' => $endDate ?? now()->toDateString()]);

        OwnershipsEvent::dispatch($ownership->id, 'ended', $ownership->property_id);

        return $this->result($ownership->refresh()->load('owner', 'property'), 'Ownership ended.');
    }

    public function delete(Ownership $ownership): ServiceResult
    {
        $propertyId = $ownership->property_id;
        $ownershipId = $ownership->id;

        $ownership->delete();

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

    private function ensureHouseholdExistsForProperty(Ownership $ownership): void
    {
        if (! $ownership->property_id) {
            return;
        }

        if (Household::query()->where('property_id', $ownership->property_id)->exists()) {
            return;
        }

        $property = Property::query()->find($ownership->property_id);

        Household::query()->create([
            'property_id' => $ownership->property_id,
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
