<?php

namespace Packages\Occupancy\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Occupancy\Contracts\OccupancyServiceContract;
use Packages\Occupancy\Services\OccupancyService;

class OccupancyServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Occupancy';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(OccupancyServiceContract::class, OccupancyService::class);
    }
}