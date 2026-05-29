<?php

namespace Packages\Committee\Services;

use App\Services\BaseService;
use Packages\Committee\Contracts\CommitteeServiceContract;

class CommitteeService extends BaseService implements CommitteeServiceContract
{
    public function moduleName(): string
    {
        return 'Committee';
    }
}