<?php

namespace Packages\Queries\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Illuminate\Support\Facades\Gate;
use Packages\Queries\Models\QueryTicket;
use Packages\Queries\Contracts\QueriesServiceContract;
use Packages\Queries\Policies\QueryTicketPolicy;
use Packages\Queries\Services\QueriesService;

class QueriesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Queries';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(QueriesServiceContract::class, QueriesService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(QueryTicket::class, QueryTicketPolicy::class);
    }
}