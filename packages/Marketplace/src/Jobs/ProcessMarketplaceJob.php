<?php

namespace Packages\Marketplace\Jobs;

use App\Jobs\ModuleJob;

class ProcessMarketplaceJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('marketplace');
    }

    public function handle(): void
    {
    }
}