<?php

namespace Packages\Identity\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Identity\Contracts\IdentityServiceContract;
use Packages\Identity\Services\IdentityService;

class IdentityServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Identity';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(IdentityServiceContract::class, IdentityService::class);
    }
}