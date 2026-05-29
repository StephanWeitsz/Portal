<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Packages\Audit\Providers\AuditServiceProvider;
use Packages\Committee\Providers\CommitteeServiceProvider;
use Packages\Compliance\Providers\ComplianceServiceProvider;
use Packages\Core\Providers\CoreServiceProvider;
use Packages\Documents\Providers\DocumentsServiceProvider;
use Packages\Events\Providers\EventsServiceProvider;
use Packages\Finance\Providers\FinanceServiceProvider;
use Packages\Households\Providers\HouseholdsServiceProvider;
use Packages\Identity\Providers\IdentityServiceProvider;
use Packages\Incidents\Providers\IncidentsServiceProvider;
use Packages\Marketplace\Providers\MarketplaceServiceProvider;
use Packages\Notifications\Providers\NotificationsServiceProvider;
use Packages\Occupancy\Providers\OccupancyServiceProvider;
use Packages\Ownerships\Providers\OwnershipsServiceProvider;
use Packages\Posts\Providers\PostsServiceProvider;
use Packages\Properties\Providers\PropertiesServiceProvider;
use Packages\Pwa\Providers\PwaServiceProvider;
use Packages\Queries\Providers\QueriesServiceProvider;
use Packages\Rules\Providers\RulesServiceProvider;
use Packages\Vehicles\Providers\VehiclesServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /** @var array<class-string<ServiceProvider>> */
    private array $moduleProviders = [
        CoreServiceProvider::class,
        IdentityServiceProvider::class,
        HouseholdsServiceProvider::class,
        PropertiesServiceProvider::class,
        OwnershipsServiceProvider::class,
        OccupancyServiceProvider::class,
        FinanceServiceProvider::class,
        PostsServiceProvider::class,
        MarketplaceServiceProvider::class,
        RulesServiceProvider::class,
        VehiclesServiceProvider::class,
        QueriesServiceProvider::class,
        IncidentsServiceProvider::class,
        EventsServiceProvider::class,
        NotificationsServiceProvider::class,
        ComplianceServiceProvider::class,
        DocumentsServiceProvider::class,
        CommitteeServiceProvider::class,
        AuditServiceProvider::class,
        PwaServiceProvider::class,
    ];

    public function register(): void
    {
        foreach ($this->moduleProviders as $provider) {
            $this->app->register($provider);
        }
    }
}