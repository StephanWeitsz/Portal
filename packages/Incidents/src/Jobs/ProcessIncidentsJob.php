<?php

namespace Packages\Incidents\Jobs;

use Packages\Core\Jobs\ModuleJob;

class ProcessIncidentsJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('incidents');
    }

    public function handle(): void
    {
    }
}