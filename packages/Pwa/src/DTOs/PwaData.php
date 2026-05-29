<?php

namespace Packages\Pwa\DTOs;

use App\DTOs\DataTransferObject;

readonly class PwaData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}