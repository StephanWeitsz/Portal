<?php

namespace Packages\Posts\Providers;

use Packages\Core\Support\AbstractModuleServiceProvider;
use Illuminate\Support\Facades\Gate;
use Packages\Posts\Contracts\PostsServiceContract;
use Packages\Posts\Models\CommunityPost;
use Packages\Posts\Models\CommunityPostComment;
use Packages\Posts\Models\CommunityPostReport;
use Packages\Posts\Policies\CommunityPostCommentPolicy;
use Packages\Posts\Policies\CommunityPostPolicy;
use Packages\Posts\Policies\CommunityPostReportPolicy;
use Packages\Posts\Services\PostsService;

class PostsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Posts';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(PostsServiceContract::class, PostsService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(CommunityPost::class, CommunityPostPolicy::class);
        Gate::policy(CommunityPostComment::class, CommunityPostCommentPolicy::class);
        Gate::policy(CommunityPostReport::class, CommunityPostReportPolicy::class);
    }
}
