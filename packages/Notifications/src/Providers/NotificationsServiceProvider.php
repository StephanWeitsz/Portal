<?php

namespace Packages\Notifications\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Notifications\Contracts\NotificationsServiceContract;
use Packages\Notifications\Services\NotificationsService;

class NotificationsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Notifications';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(NotificationsServiceContract::class, NotificationsService::class);
    }
}