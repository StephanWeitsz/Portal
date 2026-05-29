<?php

namespace Packages\Audit\DTOs;

use App\DTOs\DataTransferObject;

readonly class AuditData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}