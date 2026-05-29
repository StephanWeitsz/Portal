<?php

namespace Packages\Households\Jobs;

use App\Jobs\ModuleJob;

class ProcessHouseholdsJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('households');
    }

    public function handle(): void
    {
    }
}