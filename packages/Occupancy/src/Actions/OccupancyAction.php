<?php

namespace Packages\Occupancy\Actions;

use App\Actions\BaseAction;
use App\Services\ServiceResult;
use Packages\Occupancy\Contracts\OccupancyServiceContract;
use Packages\Occupancy\DTOs\OccupancyData;

class OccupancyAction extends BaseAction
{
    public function __construct(private readonly OccupancyServiceContract $occupancy) {}

    protected function handle(mixed ...$arguments): ServiceResult
    {
        $data = $arguments[0] ?? null;

        if (! $data instanceof OccupancyData) {
            $data = OccupancyData::fromArray((array) $data);
        }

        return $this->occupancy->create($data);
    }
}
