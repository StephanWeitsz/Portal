<?php

namespace Packages\Pwa\Jobs;

use Packages\Core\Jobs\ModuleJob;

class ProcessPwaJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('pwa');
    }

    public function handle(): void
    {
    }
}