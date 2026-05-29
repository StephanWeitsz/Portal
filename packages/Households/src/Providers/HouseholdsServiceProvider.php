<?php

namespace Packages\Households\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Households\Contracts\HouseholdsServiceContract;
use Packages\Households\Services\HouseholdsService;

class HouseholdsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Households';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(HouseholdsServiceContract::class, HouseholdsService::class);
    }
}