<?php

namespace Packages\Compliance\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Compliance\Contracts\ComplianceServiceContract;
use Packages\Compliance\Services\ComplianceService;

class ComplianceServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Compliance';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(ComplianceServiceContract::class, ComplianceService::class);
    }
}