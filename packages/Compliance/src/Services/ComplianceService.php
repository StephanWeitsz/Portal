<?php

namespace Packages\Compliance\Services;

use Packages\Core\Services\BaseService;
use Packages\Compliance\Contracts\ComplianceServiceContract;

class ComplianceService extends BaseService implements ComplianceServiceContract
{
    public function moduleName(): string
    {
        return 'Compliance';
    }
}