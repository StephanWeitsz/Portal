<?php

namespace Packages\Audit\Services;

use App\Services\BaseService;
use Packages\Audit\Contracts\AuditServiceContract;

class AuditService extends BaseService implements AuditServiceContract
{
    public function moduleName(): string
    {
        return 'Audit';
    }
}