<?php

namespace Packages\Compliance\DTOs;

use App\DTOs\DataTransferObject;

readonly class ComplianceData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}