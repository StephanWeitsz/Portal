<?php

namespace Packages\Events\Jobs;

use Packages\Core\Jobs\ModuleJob;

class ProcessEventsJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('events');
    }

    public function handle(): void
    {
    }
}