<?php

namespace Packages\Identity\Services;

use App\Services\BaseService;
use Packages\Identity\Contracts\IdentityServiceContract;

class IdentityService extends BaseService implements IdentityServiceContract
{
    public function moduleName(): string
    {
        return 'Identity';
    }
}