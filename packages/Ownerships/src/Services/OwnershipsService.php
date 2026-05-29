<?php

namespace Packages\Ownerships\Services;

use App\Services\BaseService;
use Packages\Ownerships\Contracts\OwnershipsServiceContract;

class OwnershipsService extends BaseService implements OwnershipsServiceContract
{
    public function moduleName(): string
    {
        return 'Ownerships';
    }
}