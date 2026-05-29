<?php

namespace Packages\Queries\Services;

use App\Services\BaseService;
use Packages\Queries\Contracts\QueriesServiceContract;

class QueriesService extends BaseService implements QueriesServiceContract
{
    public function moduleName(): string
    {
        return 'Queries';
    }
}