<?php

namespace Packages\Events\Services;

use Packages\Core\Services\BaseService;
use Packages\Events\Contracts\EventsServiceContract;

class EventsService extends BaseService implements EventsServiceContract
{
    public function moduleName(): string
    {
        return 'Events';
    }
}