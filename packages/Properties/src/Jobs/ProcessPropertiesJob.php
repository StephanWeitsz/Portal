<?php

namespace Packages\Properties\Jobs;

use Packages\Core\Jobs\ModuleJob;

class ProcessPropertiesJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('properties');
    }

    public function handle(): void {}
}
