<?php

namespace Packages\Audit\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Audit\Contracts\AuditServiceContract;
use Packages\Audit\Services\AuditService;

class AuditServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Audit';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(AuditServiceContract::class, AuditService::class);
    }
}