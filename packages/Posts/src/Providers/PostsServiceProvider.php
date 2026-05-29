<?php

namespace Packages\Posts\Providers;

use App\Support\AbstractModuleServiceProvider;
use Packages\Posts\Contracts\PostsServiceContract;
use Packages\Posts\Services\PostsService;

class PostsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Posts';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(PostsServiceContract::class, PostsService::class);
    }
}