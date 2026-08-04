<?php

namespace Packages\Rules\Services;

use Packages\Core\Services\BaseService;
use Packages\Rules\Contracts\RulesServiceContract;

class RulesService extends BaseService implements RulesServiceContract
{
    public function moduleName(): string
    {
        return 'Rules';
    }
}