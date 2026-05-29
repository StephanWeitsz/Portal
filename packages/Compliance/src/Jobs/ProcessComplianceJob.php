<?php

namespace Packages\Compliance\Jobs;

use App\Jobs\ModuleJob;

class ProcessComplianceJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('compliance');
    }

    public function handle(): void
    {
    }
}