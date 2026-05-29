<?php

namespace Packages\Posts\Jobs;

use App\Jobs\ModuleJob;

class ProcessPostsJob extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('posts');
    }

    public function handle(): void
    {
    }
}