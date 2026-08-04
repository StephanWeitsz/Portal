<?php

namespace Packages\Properties\Contracts;

use Packages\Core\Services\ServiceResult;
use Packages\Properties\DTOs\PropertiesData;
use Packages\Properties\Models\Property;

interface PropertiesServiceContract
{
    public function moduleName(): string;

    public function create(PropertiesData $data): ServiceResult;

    public function update(Property $property, PropertiesData $data): ServiceResult;

    public function list(): ServiceResult;
}
