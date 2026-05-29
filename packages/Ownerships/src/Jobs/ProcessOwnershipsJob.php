<?php

namespace Packages\Ownerships\Jobs;

use App\Jobs\ModuleJob;

class ProcessOwnershipsJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('ownerships');
    }

    public function handle(): void
    {
    }
}