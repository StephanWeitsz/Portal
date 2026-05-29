<?php

namespace Packages\Vehicles\Jobs;

use App\Jobs\ModuleJob;

class ProcessVehiclesJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('vehicles');
    }

    public function handle(): void
    {
    }
}