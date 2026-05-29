<?php

namespace Packages\Finance\Jobs;

use App\Jobs\ModuleJob;

class ProcessFinanceJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('finance');
    }

    public function handle(): void
    {
    }
}