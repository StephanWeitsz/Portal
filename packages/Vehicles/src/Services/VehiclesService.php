<?php

namespace Packages\Vehicles\Services;

use App\Services\BaseService;
use Packages\Vehicles\Contracts\VehiclesServiceContract;

class VehiclesService extends BaseService implements VehiclesServiceContract
{
    public function moduleName(): string
    {
        return 'Vehicles';
    }
}
