<?php

namespace Packages\Occupancy\Services;

use Illuminate\Validation\ValidationException;
use Packages\Core\Services\BaseService;
use Packages\Core\Services\ServiceResult;
use Packages\Households\Models\Household;
use Packages\Occupancy\Contracts\OccupancyServiceContract;
use Packages\Occupancy\DTOs\OccupancyData;
use Packages\Occupancy\Events\OccupancyEvent;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;

class OccupancyService extends BaseService implements OccupancyServiceContract
{
    public function moduleName(): string
    {
        return 'Occupancy';
    }

    public function create(OccupancyData $data): ServiceResult
    {
        $occupant = $this->saveOccupant($data);
        $data = $this->withOccupant($data, $occupant);
        $occupancy = Occupancy::create($this->attributes($data));

        OccupancyEvent::dispatch($occupancy->id, 'created', $occupancy->property_id);

        return $this->result($occupancy->load('occupant.user', 'resident', 'property'), 'Resident recorded.');
    }

    public function update(Occupancy $occupancy, OccupancyData $data): ServiceResult
    {
        $occupant = $this->saveOccupant($data, $occupancy->occupant);
        $data = $this->withOccupant($data, $occupant);
        $occupancy->update($this->attributes($data));

        OccupancyEvent::dispatch($occupancy->id, 'updated', $occupancy->property_id);

        return $this->result($occupancy->refresh()->load('occupant.user', 'resident', 'property'), 'Resident updated.');
    }

    public function end(Occupancy $occupancy, ?string $endDate = null): ServiceResult
    {
        $occupant = $occupancy->occupant;
        $occupancy->update(['end_date' => $endDate ?? now()->toDateString()]);
        $this->syncOccupantHousehold($occupant);

        OccupancyEvent::dispatch($occupancy->id, 'ended', $occupancy->property_id);

        return $this->result($occupancy->refresh()->load('resident', 'property'), 'Resident record ended.');
    }

    public function delete(Occupancy $occupancy): ServiceResult
    {
        $propertyId = $occupancy->property_id;
        $occupancyId = $occupancy->id;
        $occupant = $occupancy->occupant;

        $occupancy->delete();
        $this->syncOccupantHousehold($occupant);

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

    private function saveOccupant(OccupancyData $data, ?Occupant $existingOccupant = null): Occupant
    {
        $household = $this->householdForProperty($data->property_id);
        $attributes = [
            'household_id' => $household?->id,
            'user_id' => $data->resident_id,
            'name' => $data->occupant_name,
            'email' => $data->occupant_email,
            'phone' => $data->occupant_phone,
            'id_number' => $data->occupant_id_number,
            'relationship' => $data->occupant_relationship,
            'notes' => $data->occupant_notes,
        ];

        if ($existingOccupant) {
            $this->ensureUserLinkAvailable($data->resident_id, $existingOccupant);
            $existingOccupant->update($attributes);

            return $existingOccupant->refresh();
        }

        if ($data->resident_id !== null) {
            $linkedOccupant = Occupant::query()->where('user_id', $data->resident_id)->first();

            if ($linkedOccupant) {
                if ($linkedOccupant->household_id !== null && $linkedOccupant->household_id !== $household?->id) {
                    throw ValidationException::withMessages([
                        'resident_id' => 'This portal user is already linked to another household.',
                    ]);
                }

                $linkedOccupant->fill(array_filter($attributes, fn ($value): bool => $value !== null));
                $linkedOccupant->household_id = $household?->id;
                $linkedOccupant->save();

                return $linkedOccupant->refresh();
            }
        }

        return Occupant::query()->create($attributes);
    }

    private function withOccupant(OccupancyData $data, Occupant $occupant): OccupancyData
    {
        return new OccupancyData(
            id: $data->id,
            occupant_id: $occupant->id,
            resident_id: $occupant->user_id,
            property_id: $data->property_id,
            start_date: $data->start_date,
            end_date: $data->end_date,
            status: $data->status,
            occupant_name: $data->occupant_name,
            occupant_email: $data->occupant_email,
            occupant_phone: $data->occupant_phone,
            occupant_id_number: $data->occupant_id_number,
            occupant_relationship: $data->occupant_relationship,
            occupant_notes: $data->occupant_notes,
        );
    }

    private function ensureUserLinkAvailable(?int $userId, Occupant $currentOccupant): void
    {
        if ($userId === null) {
            return;
        }

        $linkedOccupant = Occupant::query()
            ->where('user_id', $userId)
            ->whereKeyNot($currentOccupant->id)
            ->first();

        if ($linkedOccupant) {
            throw ValidationException::withMessages([
                'resident_id' => 'This portal user is already linked to another resident record.',
            ]);
        }
    }

    private function syncOccupantHousehold(?Occupant $occupant): void
    {
        if (! $occupant) {
            return;
        }

        $currentOccupancy = $occupant->occupancies()
            ->whereNull('end_date')
            ->with('property')
            ->latest('start_date')
            ->first();

        $occupant->update([
            'household_id' => $currentOccupancy ? $this->householdForProperty($currentOccupancy->property_id)?->id : null,
        ]);
    }

    private function householdForProperty(?int $propertyId): ?Household
    {
        if (! $propertyId) {
            return null;
        }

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
