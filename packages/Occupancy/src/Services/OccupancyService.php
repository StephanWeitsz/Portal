<?php

namespace Packages\Occupancy\Services;

use Packages\Core\Services\BaseService;
use Packages\Core\Services\ServiceResult;
use Packages\Households\Models\Household;
use Packages\Occupancy\Contracts\OccupancyServiceContract;
use Packages\Occupancy\DTOs\OccupancyData;
use Packages\Occupancy\Events\OccupancyEvent;
use Packages\Occupancy\Models\Occupancy;
use Packages\Properties\Models\Property;

class OccupancyService extends BaseService implements OccupancyServiceContract
{
    public function moduleName(): string
    {
        return 'Occupancy';
    }

    public function create(OccupancyData $data): ServiceResult
    {
        $occupancy = Occupancy::create($this->attributes($data));
        $this->ensureHouseholdExistsForProperty($occupancy);

        OccupancyEvent::dispatch($occupancy->id, 'created', $occupancy->property_id);

        return $this->result($occupancy->load('occupant.user', 'resident', 'property'), 'Resident recorded.');
    }

    public function update(Occupancy $occupancy, OccupancyData $data): ServiceResult
    {
        $occupancy->update($this->attributes($data));
        $this->ensureHouseholdExistsForProperty($occupancy);

        OccupancyEvent::dispatch($occupancy->id, 'updated', $occupancy->property_id);

        return $this->result($occupancy->refresh()->load('occupant.user', 'resident', 'property'), 'Resident updated.');
    }

    public function end(Occupancy $occupancy, ?string $endDate = null): ServiceResult
    {
        $occupancy->update(['end_date' => $endDate ?? now()->toDateString()]);

        OccupancyEvent::dispatch($occupancy->id, 'ended', $occupancy->property_id);

        return $this->result($occupancy->refresh()->load('resident', 'property'), 'Resident record ended.');
    }

    public function delete(Occupancy $occupancy): ServiceResult
    {
        $propertyId = $occupancy->property_id;
        $occupancyId = $occupancy->id;

        $occupancy->delete();

        OccupancyEvent::dispatch($occupancyId, 'deleted', $propertyId);

        return $this->result(message: 'Resident record deactivated.');
    }

    public function historyForProperty(int $propertyId): ServiceResult
    {
        return $this->result(
            Occupancy::query()
                ->with('resident')
                ->with('occupant.user')
                ->where('property_id', $propertyId)
                ->orderByDesc('start_date')
                ->get(),
        );
    }

    public function list(): ServiceResult
    {
        return $this->result(
            Occupancy::query()
                ->with(['occupant.user', 'resident', 'property'])
                ->latest('end_date')
                ->orderByDesc('start_date')
                ->get(),
        );
    }

    private function attributes(OccupancyData $data): array
    {
        return [
            'occupant_id' => $data->occupant_id,
            'resident_id' => $data->resident_id,
            'property_id' => $data->property_id,
            'start_date' => $data->start_date,
            'end_date' => $data->end_date,
            'status' => $data->status,
        ];
    }

    private function ensureHouseholdExistsForProperty(Occupancy $occupancy): void
    {
        if (! $occupancy->property_id) {
            return;
        }

        if (Household::query()->where('property_id', $occupancy->property_id)->exists()) {
            return;
        }

        $property = Property::query()->find($occupancy->property_id);

        Household::query()->create([
            'property_id' => $occupancy->property_id,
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
