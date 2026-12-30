<?php

namespace Packages\Households\Services;

use Packages\Core\Services\BaseService;
use Packages\Core\Services\ServiceResult;
use Packages\Households\Contracts\HouseholdsServiceContract;
use Packages\Households\DTOs\HouseholdsData;
use Packages\Households\Events\HouseholdsEvent;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupant;

class HouseholdsService extends BaseService implements HouseholdsServiceContract
{
    public function moduleName(): string
    {
        return 'Households';
    }

    public function create(HouseholdsData $data): ServiceResult
    {
        $household = Household::create($this->attributes($data));
        $this->syncOccupants($household, $data);

        HouseholdsEvent::dispatch($household->id, 'created');

        return $this->result($household->load('occupants.user', 'users', 'primaryContact'), 'Household created.');
    }

    public function update(Household $household, HouseholdsData $data): ServiceResult
    {
        if ($household->hasManagedResidents()) {
            if ($household->property_id != $data->property_id || $household->primary_contact_id != $data->primary_contact_id) {
                throw \Illuminate\Validation\ValidationException::withMessages(['property_id' => 'Manage verified residents through Residents.']);
            }
            $household->update(['household_name' => $data->household_name, 'payment_status' => $data->payment_status]);

            return $this->result($household, 'Household details updated. Manage household members through Residents.');
        }
        $household->update($this->attributes($data));
        $this->syncOccupants($household, $data);

        HouseholdsEvent::dispatch($household->id, 'updated');

        return $this->result($household->refresh()->load('occupants.user', 'users', 'primaryContact'), 'Household updated.');
    }

    public function list(): ServiceResult
    {
        return $this->result(
            Household::query()
                ->with(['property', 'occupants.user', 'users', 'primaryContact'])
                ->orderBy('household_name')
                ->get(),
        );
    }

    private function attributes(HouseholdsData $data): array
    {
        return [
            'property_id' => $data->property_id,
            'household_name' => $data->household_name,
            'payment_status' => $data->payment_status,
            'primary_contact_id' => $data->primary_contact_id,
        ];
    }

    private function syncMembers(Household $household, HouseholdsData $data): void
    {
        if ($data->members !== []) {
            $members = collect($data->members)
                ->filter(fn (array $member): bool => ! empty($member['user_id']))
                ->mapWithKeys(fn (array $member): array => [(int) $member['user_id'] => [
                    'relationship' => $member['relationship'] ?? null,
                    'is_primary' => (bool) ($member['is_primary'] ?? false),
                ]])
                ->all();

            if ($data->primary_contact_id && ! isset($members[$data->primary_contact_id])) {
                $members[$data->primary_contact_id] = ['relationship' => 'primary', 'is_primary' => true];
            }

            $household->users()->sync($members);

            return;
        }

        if ($data->user_ids === []) {
            return;
        }

        $household->users()->syncWithPivotValues($data->user_ids, [
            'is_primary' => false,
        ]);
    }

    private function syncOccupants(Household $household, HouseholdsData $data): void
    {
        if ($data->occupants === []) {
            $this->syncMembers($household, $data);

            return;
        }

        $keptOccupantIds = [];
        $members = [];

        foreach ($data->occupants as $occupantData) {
            if (blank($occupantData['name'] ?? null) && blank($occupantData['user_id'] ?? null)) {
                continue;
            }

            $occupant = null;

            if (! empty($occupantData['id'])) {
                $occupant = Occupant::query()->where('household_id', $household->id)->find((int) $occupantData['id']);
            }

            if (! $occupant && ! empty($occupantData['user_id'])) {
                $linkedOccupant = Occupant::query()->where('user_id', $occupantData['user_id'])->first();

                if ($linkedOccupant && $linkedOccupant->household_id !== null && $linkedOccupant->household_id !== $household->id) {
                    continue;
                }

                $occupant = $linkedOccupant;
            }

            if (! $occupant) {
                $occupant = new Occupant(['household_id' => $household->id]);
            }

            $attributes = [
                'household_id' => $household->id,
                'user_id' => $occupantData['user_id'] ?? null,
                'name' => $occupantData['name'] ?? null,
                'email' => $occupantData['email'] ?? null,
                'phone' => $occupantData['phone'] ?? null,
                'relationship' => $occupantData['relationship'] ?? null,
                'id_number' => $occupantData['id_number'] ?? null,
                'notes' => $occupantData['notes'] ?? null,
            ];

            if ($occupant->exists && $occupant->user_id !== null && empty($occupantData['id'])) {
                $attributes = array_merge($occupant->only(['household_id', 'user_id', 'name', 'email', 'phone', 'relationship', 'id_number', 'notes']), [
                    'household_id' => $occupant->household_id ?? $household->id,
                ]);
            }

            $occupant->fill($attributes)->save();

            $keptOccupantIds[] = $occupant->id;

            if ($occupant->user_id) {
                $members[$occupant->user_id] = [
                    'relationship' => $occupant->relationship,
                    'is_primary' => $household->primary_contact_id === $occupant->user_id,
                ];
            }
        }

        $household->occupants()
            ->whereNotIn('id', $keptOccupantIds)
            ->whereDoesntHave('vehicleTagApplications')
            ->delete();

        if ($household->primary_contact_id && ! isset($members[$household->primary_contact_id])) {
            $members[$household->primary_contact_id] = ['relationship' => 'primary', 'is_primary' => true];
        }

        $household->users()->sync($members);
    }
}
