<?php

namespace Packages\Queries\Jobs;

use Packages\Core\Jobs\ModuleJob;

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