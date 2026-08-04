<?php

namespace Packages\Households\Jobs;

use Packages\Core\Jobs\ModuleJob;

class ProcessHouseholdsJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('households');
    }

    public function handle(): void {}
}
