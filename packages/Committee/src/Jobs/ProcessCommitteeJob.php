<?php

namespace Packages\Committee\Jobs;

use App\Jobs\ModuleJob;

class ProcessCommitteeJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('committee');
    }

    public function handle(): void
    {
    }
}