<?php

namespace Packages\Queries\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class QueriesData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}