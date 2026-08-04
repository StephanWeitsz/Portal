<?php

namespace Packages\Compliance\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Illuminate\Support\Facades\Gate;
use Packages\Compliance\Contracts\ComplianceServiceContract;
use Packages\Compliance\Models\ComplianceCase;
use Packages\Compliance\Policies\ComplianceCasePolicy;
use Packages\Compliance\Services\ComplianceService;

class ComplianceServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Compliance';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(ComplianceServiceContract::class, ComplianceService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(ComplianceCase::class, ComplianceCasePolicy::class);
    }
}