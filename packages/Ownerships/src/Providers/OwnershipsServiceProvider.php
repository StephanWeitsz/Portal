<?php

namespace Packages\Ownerships\Providers;

use Illuminate\Support\Facades\Gate;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Ownerships\Console\Commands\ImportOwnerships;
use Packages\Ownerships\Contracts\OwnershipsServiceContract;
use Packages\Ownerships\Models\Ownership;
use Packages\Ownerships\Policies\OwnershipsPolicy;
use Packages\Ownerships\Services\OwnershipsService;

class OwnershipsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Ownerships';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(OwnershipsServiceContract::class, OwnershipsService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Ownership::class, OwnershipsPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                ImportOwnerships::class,
            ]);
        }
    }
}
