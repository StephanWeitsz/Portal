<?php

namespace Packages\Marketplace\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Marketplace\Console\Commands\ExpireMarketplaceAdsCommand;
use Packages\Marketplace\Contracts\MarketplaceServiceContract;
use Packages\Marketplace\Services\MarketplaceService;

class MarketplaceServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Marketplace';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(MarketplaceServiceContract::class, MarketplaceService::class);
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                ExpireMarketplaceAdsCommand::class,
            ]);
        }
    }
}
