<?php

namespace Packages\Documents\Services;

use App\Services\BaseService;
use Packages\Documents\Contracts\DocumentsServiceContract;

class DocumentsService extends BaseService implements DocumentsServiceContract
{
    public function moduleName(): string
    {
        return 'Documents';
    }
}