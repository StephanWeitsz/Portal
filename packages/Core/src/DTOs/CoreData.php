<?php

namespace Packages\Core\DTOs;

use App\DTOs\DataTransferObject;

readonly class CoreData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}