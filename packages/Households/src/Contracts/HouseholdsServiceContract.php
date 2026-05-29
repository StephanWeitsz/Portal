<?php

namespace Packages\Households\Contracts;

use App\Services\ServiceResult;
use Packages\Households\DTOs\HouseholdsData;
use Packages\Households\Models\Household;

interface HouseholdsServiceContract
{
    public function moduleName(): string;

    public function create(HouseholdsData $data): ServiceResult;

    public function update(Household $household, HouseholdsData $data): ServiceResult;

    public function list(): ServiceResult;
}
