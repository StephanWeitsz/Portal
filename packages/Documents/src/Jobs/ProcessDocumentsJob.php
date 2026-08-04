<?php

namespace Packages\Documents\Jobs;

use Packages\Core\Jobs\ModuleJob;

class ProcessDocumentsJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('documents');
    }

    public function handle(): void
    {
    }
}