<?php

namespace Packages\Events\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Illuminate\Support\Facades\Gate;
use Packages\Events\Console\Commands\SendEventRemindersCommand;
use Packages\Events\Contracts\EventsServiceContract;
use Packages\Events\Models\CommunityEvent;
use Packages\Events\Policies\CommunityEventPolicy;
use Packages\Events\Services\EventsService;

class EventsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Events';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(EventsServiceContract::class, EventsService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(CommunityEvent::class, CommunityEventPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([SendEventRemindersCommand::class]);
        }
    }
}
