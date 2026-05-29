<?php

namespace Packages\Core\Jobs;

use App\Jobs\ModuleJob;

class ProcessCoreJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('core');
    }

    public function handle(): void
    {
    }
}