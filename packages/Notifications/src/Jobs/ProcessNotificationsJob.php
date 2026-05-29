<?php

namespace Packages\Notifications\Jobs;

use App\Jobs\ModuleJob;

class ProcessNotificationsJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
    }
}