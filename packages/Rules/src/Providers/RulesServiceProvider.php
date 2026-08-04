<?php

namespace Packages\Rules\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Illuminate\Support\Facades\Gate;
use Packages\Rules\Contracts\RulesServiceContract;
use Packages\Rules\Models\HoaRule;
use Packages\Rules\Policies\HoaRulePolicy;
use Packages\Rules\Services\RulesService;

class RulesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Rules';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(RulesServiceContract::class, RulesService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(HoaRule::class, HoaRulePolicy::class);
    }
}