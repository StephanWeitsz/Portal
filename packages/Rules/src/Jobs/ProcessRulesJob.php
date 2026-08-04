<?php

namespace Packages\Rules\Jobs;

use Packages\Core\Jobs\ModuleJob;

class ProcessRulesJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('rules');
    }

    public function handle(): void
    {
    }
}