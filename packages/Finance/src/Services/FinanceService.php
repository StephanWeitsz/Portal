<?php

namespace Packages\Finance\Services;

use App\Services\BaseService;
use Packages\Finance\Contracts\FinanceServiceContract;

class FinanceService extends BaseService implements FinanceServiceContract
{
    public function moduleName(): string
    {
        return 'Finance';
    }
}