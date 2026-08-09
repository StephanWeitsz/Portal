<?php

namespace Packages\Rules\Providers;

use Illuminate\Support\Facades\Gate;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Rules\Console\Commands\ImportHoaRules;
use Packages\Rules\Models\HoaRule;
use Packages\Rules\Policies\HoaRulePolicy;

class RulesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Rules';

    protected string $modulePath = __DIR__.'/..';

    public function boot(): void
    {
        parent::boot();

        Gate::policy(HoaRule::class, HoaRulePolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                ImportHoaRules::class,
            ]);
        }
    }
}
