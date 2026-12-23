<?php

namespace Packages\Households\Providers;

use Illuminate\Support\Facades\Gate;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Households\Console\Commands\ImportHouseholds;
use Packages\Households\Contracts\HouseholdsServiceContract;
use Packages\Households\Models\Household;
use Packages\Households\Policies\HouseholdsPolicy;
use Packages\Households\Services\HouseholdsService;

class HouseholdsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Households';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(HouseholdsServiceContract::class, HouseholdsService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Household::class, HouseholdsPolicy::class);

        // The web CSV importer also invokes this command via Artisan::call.
        $this->commands([
            ImportHouseholds::class,
        ]);
    }
}
