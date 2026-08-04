<?php

namespace Packages\Compliance\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class ComplianceData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}