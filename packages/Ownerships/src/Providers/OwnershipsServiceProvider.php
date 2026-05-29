<?php

namespace Packages\Ownerships\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Ownerships\Contracts\OwnershipsServiceContract;
use Packages\Ownerships\Services\OwnershipsService;

class OwnershipsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Ownerships';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(OwnershipsServiceContract::class, OwnershipsService::class);
    }
}