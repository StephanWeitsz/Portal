<?php

namespace Packages\Incidents\Jobs;

use App\Jobs\ModuleJob;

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