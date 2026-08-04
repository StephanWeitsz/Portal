<?php

namespace Packages\Pwa\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Pwa\Contracts\PwaServiceContract;
use Packages\Pwa\Services\PwaService;

class PwaServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Pwa';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(PwaServiceContract::class, PwaService::class);
    }
}