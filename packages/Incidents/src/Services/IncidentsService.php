<?php

namespace Packages\Incidents\Services;

use Packages\Core\Services\BaseService;
use Packages\Incidents\Contracts\IncidentsServiceContract;

class IncidentsService extends BaseService implements IncidentsServiceContract
{
    public function moduleName(): string
    {
        return 'Incidents';
    }
}