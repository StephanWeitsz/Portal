<?php

namespace Packages\Incidents\DTOs;

use App\DTOs\DataTransferObject;

readonly class IncidentsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}