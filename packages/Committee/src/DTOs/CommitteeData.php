<?php

namespace Packages\Committee\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class CommitteeData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}