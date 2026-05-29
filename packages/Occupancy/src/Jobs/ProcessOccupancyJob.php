<?php

namespace Packages\Occupancy\Jobs;

use App\Jobs\ModuleJob;

class ProcessOccupancyJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('occupancy');
    }

    public function handle(): void
    {
    }
}