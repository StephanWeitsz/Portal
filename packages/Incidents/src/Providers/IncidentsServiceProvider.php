<?php

namespace Packages\Incidents\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Incidents\Contracts\IncidentsServiceContract;
use Packages\Incidents\Services\IncidentsService;

class IncidentsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Incidents';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(IncidentsServiceContract::class, IncidentsService::class);
    }
}