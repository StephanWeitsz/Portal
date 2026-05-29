<?php

namespace Packages\Identity\DTOs;

use App\DTOs\DataTransferObject;

readonly class IdentityData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}