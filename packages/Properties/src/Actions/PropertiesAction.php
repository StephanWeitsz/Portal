<?php

namespace Packages\Properties\Actions;

use App\Actions\BaseAction;
use App\Services\ServiceResult;
use Packages\Properties\Contracts\PropertiesServiceContract;
use Packages\Properties\DTOs\PropertiesData;
use Packages\Properties\Models\Property;

class PropertiesAction extends BaseAction
{
    public function __construct(private readonly PropertiesServiceContract $properties) {}

    protected function handle(mixed ...$arguments): ServiceResult
    {
        $data = $arguments[0] ?? null;
        $property = $arguments[1] ?? null;

        if (! $data instanceof PropertiesData) {
            $data = PropertiesData::fromArray((array) $data);
        }

        return $property instanceof Property
            ? $this->properties->update($property, $data)
            : $this->properties->create($data);
    }
}
