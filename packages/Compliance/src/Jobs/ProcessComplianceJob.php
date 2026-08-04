<?php

namespace Packages\Compliance\Jobs;

use Packages\Core\Jobs\ModuleJob;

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