<?php

namespace Packages\Properties\Services;

use Packages\Core\Services\BaseService;
use Packages\Core\Services\ServiceResult;
use Packages\Properties\Contracts\PropertiesServiceContract;
use Packages\Properties\DTOs\PropertiesData;
use Packages\Properties\Events\PropertiesEvent;
use Packages\Properties\Models\Property;

class PropertiesService extends BaseService implements PropertiesServiceContract
{
    public function moduleName(): string
    {
        return 'Properties';
    }

    public function create(PropertiesData $data): ServiceResult
    {
        $property = Property::create($this->attributes($data));

        PropertiesEvent::dispatch($property->id, 'created');

        return $this->result($property, 'Property created.');
    }

    public function update(Property $property, PropertiesData $data): ServiceResult
    {
        $property->update($this->attributes($data));

        PropertiesEvent::dispatch($property->id, 'updated');

        return $this->result($property->refresh(), 'Property updated.');
    }

    public function list(): ServiceResult
    {
        return $this->result(
            Property::query()
                ->with(['currentOwnerships.owner', 'currentOccupancies.resident'])
                ->orderBy('property_number')
                ->get(),
        );
    }

    private function attributes(PropertiesData $data): array
    {
        return [
            'property_number' => $data->property_number,
            'street' => $data->street,
            'section' => $data->section,
            'status' => $data->status,
        ];
    }
}
