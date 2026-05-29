<?php

namespace Packages\Identity\Jobs;

use App\Jobs\ModuleJob;

class ProcessIdentityJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('identity');
    }

    public function handle(): void
    {
    }
}