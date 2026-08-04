<?php

namespace Packages\Identity\Services;

use Packages\Core\Services\BaseService;
use Packages\Identity\Contracts\IdentityServiceContract;

class IdentityService extends BaseService implements IdentityServiceContract
{
    public function moduleName(): string
    {
        return 'Identity';
    }
}