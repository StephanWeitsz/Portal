<?php

namespace Packages\Occupancy\Contracts;

use App\Services\ServiceResult;
use Packages\Occupancy\DTOs\OccupancyData;
use Packages\Occupancy\Models\Occupancy;

interface OccupancyServiceContract
{
    public function moduleName(): string;

    public function create(OccupancyData $data): ServiceResult;

    public function end(Occupancy $occupancy, ?string $endDate = null): ServiceResult;

    public function historyForProperty(int $propertyId): ServiceResult;

    public function list(): ServiceResult;
}
