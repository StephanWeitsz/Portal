<?php

namespace Packages\Pwa\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class PwaData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}