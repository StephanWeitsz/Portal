<?php

namespace Packages\Core\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Core\Contracts\CoreServiceContract;
use Packages\Core\Services\CoreService;

class CoreServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Core';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(CoreServiceContract::class, CoreService::class);
    }
}