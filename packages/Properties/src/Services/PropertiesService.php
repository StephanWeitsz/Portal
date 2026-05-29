<?php

namespace Packages\Properties\Services;

use App\Services\BaseService;
use Packages\Properties\Contracts\PropertiesServiceContract;

class PropertiesService extends BaseService implements PropertiesServiceContract
{
    public function moduleName(): string
    {
        return 'Properties';
    }
}