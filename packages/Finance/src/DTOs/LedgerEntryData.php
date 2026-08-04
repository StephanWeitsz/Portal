<?php

namespace Packages\Finance\DTOs;

use Packages\Core\DTOs\DataTransferObject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

readonly class LedgerEntryData extends DataTransferObject
{
    public function __construct(
        public int $propertyId,
        public string|int|float $amount,
        public string $entryType,
        public string $direction,
        public CarbonInterface|string|null $effectiveDate = null,
        public ?int $householdId = null,
        public ?int $ownerId = null,
        public ?string $description = null,
        public ?string $externalReference = null,
        public ?Model $reference = null,
        public array $metadata = [],
    ) {
    }

    public function attributes(): array
    {
        return [
            'household_id' => $this->householdId,
            'owner_id' => $this->ownerId,
            'description' => $this->description,
            'external_reference' => $this->externalReference,
            'reference' => $this->reference,
            'metadata' => $this->metadata,
        ];
    }
}
