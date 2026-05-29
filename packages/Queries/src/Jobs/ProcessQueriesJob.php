<?php

namespace Packages\Queries\Jobs;

use App\Jobs\ModuleJob;

class ProcessQueriesJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('queries');
    }

    public function handle(): void
    {
    }
}