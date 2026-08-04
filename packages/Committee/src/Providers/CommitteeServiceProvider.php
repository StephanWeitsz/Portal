<?php

namespace Packages\Committee\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Committee\Contracts\CommitteeServiceContract;
use Packages\Committee\Services\CommitteeService;

class CommitteeServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Committee';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(CommitteeServiceContract::class, CommitteeService::class);
    }
}