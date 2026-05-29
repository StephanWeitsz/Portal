<?php

namespace Packages\Ownerships\Services;

use App\Services\BaseService;
use App\Services\ServiceResult;
use Packages\Ownerships\Contracts\OwnershipsServiceContract;
use Packages\Ownerships\DTOs\OwnershipsData;
use Packages\Ownerships\Events\OwnershipsEvent;
use Packages\Ownerships\Models\Ownership;

class OwnershipsService extends BaseService implements OwnershipsServiceContract
{
    public function moduleName(): string
    {
        return 'Ownerships';
    }

    public function create(OwnershipsData $data): ServiceResult
    {
        $ownership = Ownership::create($this->attributes($data));

        OwnershipsEvent::dispatch($ownership->id, 'created', $ownership->property_id);

        return $this->result($ownership->load('owner', 'property'), 'Ownership recorded.');
    }

    public function end(Ownership $ownership, ?string $endDate = null): ServiceResult
    {
        $ownership->update(['end_date' => $endDate ?? now()->toDateString()]);

        OwnershipsEvent::dispatch($ownership->id, 'ended', $ownership->property_id);

        return $this->result($ownership->refresh()->load('owner', 'property'), 'Ownership ended.');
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
}
