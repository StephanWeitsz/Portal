<?php

namespace Packages\Core\Services;

use App\Services\BaseService;
use Packages\Core\Contracts\CoreServiceContract;

class CoreService extends BaseService implements CoreServiceContract
{
    public function moduleName(): string
    {
        return 'Core';
    }
}