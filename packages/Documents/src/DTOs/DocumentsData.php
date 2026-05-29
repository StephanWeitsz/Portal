<?php

namespace Packages\Documents\DTOs;

use App\DTOs\DataTransferObject;

readonly class DocumentsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}