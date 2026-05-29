<?php

namespace Packages\Properties\DTOs;

use App\DTOs\DataTransferObject;

readonly class PropertiesData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}