<?php

namespace Packages\Committee\Jobs;

use Packages\Core\Jobs\ModuleJob;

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