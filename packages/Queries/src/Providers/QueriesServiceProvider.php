<?php

namespace Packages\Queries\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Queries\Contracts\QueriesServiceContract;
use Packages\Queries\Services\QueriesService;

class QueriesServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Queries';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(QueriesServiceContract::class, QueriesService::class);
    }
}