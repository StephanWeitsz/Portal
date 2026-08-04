<?php

namespace Packages\Finance\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Finance\Contracts\FinanceServiceContract;
use Packages\Finance\Services\FinanceService;

class FinanceServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Finance';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(FinanceServiceContract::class, FinanceService::class);
    }
}