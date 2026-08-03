<?php

namespace Packages\Households\Services;

use App\Services\BaseService;
use App\Services\ServiceResult;
use Packages\Households\Contracts\HouseholdsServiceContract;
use Packages\Households\DTOs\HouseholdsData;
use Packages\Households\Events\HouseholdsEvent;
use Packages\Households\Models\Household;

class HouseholdsService extends BaseService implements HouseholdsServiceContract
{
    public function moduleName(): string
    {
        return 'Households';
    }

    public function create(HouseholdsData $data): ServiceResult
    {
        $household = Household::create($this->attributes($data));
        $this->syncMembers($household, $data);

        HouseholdsEvent::dispatch($household->id, 'created');

        return $this->result($household->load('users', 'primaryContact'), 'Household created.');
    }

    public function update(Household $household, HouseholdsData $data): ServiceResult
    {
        $household->update($this->attributes($data));
        $this->syncMembers($household, $data);

        HouseholdsEvent::dispatch($household->id, 'updated');

        return $this->result($household->refresh()->load('users', 'primaryContact'), 'Household updated.');
    }

    public function list(): ServiceResult
    {
        return $this->result(
            Household::query()
                ->with(['property', 'users', 'primaryContact'])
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
}
