<?php

namespace Packages\Finance\DTOs;

use Packages\Core\DTOs\DataTransferObject;
use Carbon\CarbonInterface;

readonly class LevyRunData extends DataTransferObject
{
    public function __construct(
        public CarbonInterface|string $periodStart,
        public CarbonInterface|string|null $periodEnd = null,
        public CarbonInterface|string|null $dueDate = null,
        public ?float $defaultLevyAmount = null,
        public array $metadata = [],
    ) {
    }
}
