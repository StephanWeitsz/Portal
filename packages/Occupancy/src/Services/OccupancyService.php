<?php

namespace Packages\Occupancy\Services;

use App\Services\BaseService;
use Packages\Occupancy\Contracts\OccupancyServiceContract;

class OccupancyService extends BaseService implements OccupancyServiceContract
{
    public function moduleName(): string
    {
        return 'Occupancy';
    }
}