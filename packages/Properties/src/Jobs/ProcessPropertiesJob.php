<?php

namespace Packages\Properties\Jobs;

use App\Jobs\ModuleJob;

class ProcessPropertiesJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('properties');
    }

    public function handle(): void
    {
    }
}