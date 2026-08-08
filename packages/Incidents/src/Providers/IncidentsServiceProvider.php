<?php

namespace Packages\Incidents\Providers;

use Illuminate\Support\Facades\Gate;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Incidents\Contracts\IncidentsServiceContract;
use Packages\Incidents\Models\IncidentReport;
use Packages\Incidents\Policies\IncidentReportPolicy;
use Packages\Incidents\Services\IncidentsService;

class IncidentsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Incidents';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(IncidentsServiceContract::class, IncidentsService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(IncidentReport::class, IncidentReportPolicy::class);
    }
}
