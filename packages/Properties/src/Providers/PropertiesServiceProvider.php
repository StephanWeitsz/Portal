<?php

namespace Packages\Properties\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Occupancy\Events\OccupancyEvent;
use Packages\Ownerships\Events\OwnershipsEvent;
use Packages\Properties\Console\Commands\ImportProperties;
use Packages\Properties\Contracts\PropertiesServiceContract;
use Packages\Properties\Listeners\PropertiesListener;
use Packages\Properties\Models\Property;
use Packages\Properties\Policies\PropertiesPolicy;
use Packages\Properties\Services\PropertiesService;

class PropertiesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Properties';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(PropertiesServiceContract::class, PropertiesService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Property::class, PropertiesPolicy::class);

        Event::listen(OwnershipsEvent::class, [PropertiesListener::class, 'handle']);
        Event::listen(OccupancyEvent::class, [PropertiesListener::class, 'handle']);

        // The web CSV importer also invokes this command via Artisan::call.
        $this->commands([
            ImportProperties::class,
        ]);
    }
}
