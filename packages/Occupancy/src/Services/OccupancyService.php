<?php

namespace Packages\Occupancy\Services;

use App\Services\BaseService;
use App\Services\ServiceResult;
use Packages\Occupancy\Contracts\OccupancyServiceContract;
use Packages\Occupancy\DTOs\OccupancyData;
use Packages\Occupancy\Events\OccupancyEvent;
use Packages\Occupancy\Models\Occupancy;

class OccupancyService extends BaseService implements OccupancyServiceContract
{
    public function moduleName(): string
    {
        return 'Occupancy';
    }

    public function create(OccupancyData $data): ServiceResult
    {
        $occupancy = Occupancy::create($this->attributes($data));

        OccupancyEvent::dispatch($occupancy->id, 'created', $occupancy->property_id);

        return $this->result($occupancy->load('resident', 'property'), 'Occupancy recorded.');
    }

    public function end(Occupancy $occupancy, ?string $endDate = null): ServiceResult
    {
        $occupancy->update(['end_date' => $endDate ?? now()->toDateString()]);

        OccupancyEvent::dispatch($occupancy->id, 'ended', $occupancy->property_id);

        return $this->result($occupancy->refresh()->load('resident', 'property'), 'Occupancy ended.');
    }

    public function historyForProperty(int $propertyId): ServiceResult
    {
        return $this->result(
            Occupancy::query()
                ->with('resident')
                ->where('property_id', $propertyId)
                ->orderByDesc('start_date')
                ->get(),
        );
    }

    public function list(): ServiceResult
    {
        return $this->result(
            Occupancy::query()
                ->with(['resident', 'property'])
                ->orderByDesc('start_date')
                ->get(),
        );
    }

    private function attributes(OccupancyData $data): array
    {
        return [
            'resident_id' => $data->resident_id,
            'property_id' => $data->property_id,
            'start_date' => $data->start_date,
            'end_date' => $data->end_date,
            'status' => $data->status,
        ];
    }
}
