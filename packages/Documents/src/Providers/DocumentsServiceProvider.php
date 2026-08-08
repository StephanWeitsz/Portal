<?php

namespace Packages\Documents\Providers;

use Illuminate\Support\Facades\Gate;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Documents\Contracts\DocumentsServiceContract;
use Packages\Documents\Models\CommitteeDocument;
use Packages\Documents\Policies\DocumentsPolicy;
use Packages\Documents\Services\DocumentsService;

class DocumentsServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Documents';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(DocumentsServiceContract::class, DocumentsService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(CommitteeDocument::class, DocumentsPolicy::class);
    }
}
