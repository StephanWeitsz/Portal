<?php

namespace Packages\Occupancy\Providers;

use Illuminate\Support\Facades\Gate;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Occupancy\Console\Commands\ImportOccupancy;
use Packages\Occupancy\Contracts\OccupancyServiceContract;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Policies\OccupancyPolicy;
use Packages\Occupancy\Services\OccupancyService;

class OccupancyServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Occupancy';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(OccupancyServiceContract::class, OccupancyService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Occupancy::class, OccupancyPolicy::class);

        // The web CSV importer also invokes this command via Artisan::call.
        $this->commands([
            ImportOccupancy::class,
        ]);
    }
}
