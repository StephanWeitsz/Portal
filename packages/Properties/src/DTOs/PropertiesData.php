<?php

namespace Packages\Properties\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class PropertiesData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
        public ?string $property_number = null,
        public ?string $street = null,
        public ?string $section = null,
        public string $status = 'active',
    ) {}
}
