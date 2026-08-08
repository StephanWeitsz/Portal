<?php

namespace Packages\Committee\Providers;

use Illuminate\Support\Facades\Gate;
use Packages\Committee\Contracts\CommitteeServiceContract;
use Packages\Committee\Models\CommitteeMemberProfile;
use Packages\Committee\Policies\CommitteePolicy;
use Packages\Committee\Services\CommitteeService;
use Packages\Core\Support\AbstractModuleServiceProvider;

class CommitteeServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Committee';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(CommitteeServiceContract::class, CommitteeService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(CommitteeMemberProfile::class, CommitteePolicy::class);
    }
}
