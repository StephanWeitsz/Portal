<?php

namespace Packages\Finance\DTOs;

use Packages\Core\DTOs\DataTransferObject;
use Carbon\CarbonInterface;

readonly class StatementRunData extends DataTransferObject
{
    public function __construct(
        public CarbonInterface|string $periodStart,
        public CarbonInterface|string $periodEnd,
        public bool $renderPdf = true,
    ) {
    }
}
