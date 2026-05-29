<?php

namespace Packages\Pwa\Services;

use App\Services\BaseService;
use Packages\Pwa\Contracts\PwaServiceContract;

class PwaService extends BaseService implements PwaServiceContract
{
    public function moduleName(): string
    {
        return 'Pwa';
    }
}