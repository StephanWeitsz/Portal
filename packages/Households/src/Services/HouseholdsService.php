<?php

namespace Packages\Households\Services;

use App\Services\BaseService;
use Packages\Households\Contracts\HouseholdsServiceContract;

class HouseholdsService extends BaseService implements HouseholdsServiceContract
{
    public function moduleName(): string
    {
        return 'Households';
    }
}