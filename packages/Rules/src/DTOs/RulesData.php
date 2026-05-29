<?php

namespace Packages\Rules\DTOs;

use App\DTOs\DataTransferObject;

readonly class RulesData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}