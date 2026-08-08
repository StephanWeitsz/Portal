<?php

namespace Packages\Documents\Services;

use Packages\Core\Services\BaseService;
use Packages\Documents\Contracts\DocumentsServiceContract;
use Packages\Documents\Models\CommitteeDocument;

class DocumentsService extends BaseService implements DocumentsServiceContract
{
    public function moduleName(): string
    {
        return 'Documents';
    }

    public function storageProviders(): array
    {
        return CommitteeDocument::storageProviders();
    }

    public function categories(): array
    {
        return CommitteeDocument::defaultCategories();
    }
}
