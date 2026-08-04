<?php

namespace Packages\Committee\Services;

use Packages\Core\Services\BaseService;
use Packages\Committee\Contracts\CommitteeServiceContract;

class CommitteeService extends BaseService implements CommitteeServiceContract
{
    public function moduleName(): string
    {
        return 'Committee';
    }
}