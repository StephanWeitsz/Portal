<?php

namespace Packages\Finance\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class LedgerImportData extends DataTransferObject
{
    public function __construct(
        public int $uploadedBy,
        public string $disk,
        public string $path,
    ) {
    }
}
