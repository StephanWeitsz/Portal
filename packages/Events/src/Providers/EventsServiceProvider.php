<?php

namespace Packages\Events\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Events\Contracts\EventsServiceContract;
use Packages\Events\Services\EventsService;

class EventsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Events';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(EventsServiceContract::class, EventsService::class);
    }
}