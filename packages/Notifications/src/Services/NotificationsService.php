<?php

namespace Packages\Notifications\Services;

use App\Services\BaseService;
use Packages\Notifications\Contracts\NotificationsServiceContract;

class NotificationsService extends BaseService implements NotificationsServiceContract
{
    public function moduleName(): string
    {
        return 'Notifications';
    }
}