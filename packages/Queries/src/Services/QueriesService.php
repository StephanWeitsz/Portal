<?php

namespace Packages\Queries\Services;

use Packages\Core\Services\BaseService;
use Packages\Queries\Contracts\QueriesServiceContract;

class QueriesService extends BaseService implements QueriesServiceContract
{
    public function moduleName(): string
    {
        return 'Queries';
    }
}