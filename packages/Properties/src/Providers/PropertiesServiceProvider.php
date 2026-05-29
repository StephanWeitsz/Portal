<?php

namespace Packages\Properties\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Properties\Contracts\PropertiesServiceContract;
use Packages\Properties\Services\PropertiesService;

class PropertiesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Properties';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(PropertiesServiceContract::class, PropertiesService::class);
    }
}