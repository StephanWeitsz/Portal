<?php

namespace Packages\Rules\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Rules\Contracts\RulesServiceContract;
use Packages\Rules\Services\RulesService;

class RulesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Rules';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(RulesServiceContract::class, RulesService::class);
    }
}