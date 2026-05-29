<?php

namespace Packages\Compliance\Services;

use App\Services\BaseService;
use Packages\Compliance\Contracts\ComplianceServiceContract;

class ComplianceService extends BaseService implements ComplianceServiceContract
{
    public function moduleName(): string
    {
        return 'Compliance';
    }
}