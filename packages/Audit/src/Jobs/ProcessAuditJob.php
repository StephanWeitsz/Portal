<?php

namespace Packages\Audit\Jobs;

use App\Jobs\ModuleJob;

class ProcessAuditJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('audit');
    }

    public function handle(): void
    {
    }
}