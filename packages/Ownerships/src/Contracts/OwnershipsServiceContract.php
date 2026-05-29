<?php

namespace Packages\Ownerships\Contracts;

use App\Services\ServiceResult;
use Packages\Ownerships\DTOs\OwnershipsData;
use Packages\Ownerships\Models\Ownership;

interface OwnershipsServiceContract
{
    public function moduleName(): string;

    public function create(OwnershipsData $data): ServiceResult;

    public function end(Ownership $ownership, ?string $endDate = null): ServiceResult;

    public function historyForProperty(int $propertyId): ServiceResult;

    public function list(): ServiceResult;
}
