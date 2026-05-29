<?php

namespace Packages\Events\DTOs;

use App\DTOs\DataTransferObject;

readonly class EventsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}