<?php

namespace Packages\Events\Services;

use App\Services\BaseService;
use Packages\Events\Contracts\EventsServiceContract;

class EventsService extends BaseService implements EventsServiceContract
{
    public function moduleName(): string
    {
        return 'Events';
    }
}