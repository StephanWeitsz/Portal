<?php

namespace Packages\Marketplace\Jobs;

use Packages\Core\Jobs\ModuleJob;

class ProcessMarketplaceJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('marketplace');
    }

    public function handle(): void {}
}
