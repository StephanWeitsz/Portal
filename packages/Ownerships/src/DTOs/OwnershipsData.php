<?php

namespace Packages\Ownerships\DTOs;

use App\DTOs\DataTransferObject;

readonly class OwnershipsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}