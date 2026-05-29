<?php

namespace Packages\Marketplace\Services;

use App\Services\BaseService;
use Packages\Marketplace\Contracts\MarketplaceServiceContract;

class MarketplaceService extends BaseService implements MarketplaceServiceContract
{
    public function moduleName(): string
    {
        return 'Marketplace';
    }
}