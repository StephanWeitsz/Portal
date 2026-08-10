<?php

namespace Packages\Finance\DTOs;

use Packages\Core\DTOs\DataTransferObject;
use Carbon\CarbonInterface;

readonly class BillingPaymentData extends DataTransferObject
{
    public function __construct(
        public int $billingAccountId,
        public string|int|float $amount,
        public ?int $recordedById = null,
        public CarbonInterface|string|null $paymentDate = null,
        public ?string $reference = null,
        public ?string $method = null,
        public ?string $notes = null,
        public ?string $proofDisk = null,
        public ?string $proofPath = null,
        public ?string $proofOriginalName = null,
        public ?string $proofMimeType = null,
        public ?int $proofSize = null,
    ) {
    }

    public function attributes(): array
    {
        return [
            'payment_date' => $this->paymentDate,
            'recorded_by_id' => $this->recordedById,
            'reference' => $this->reference,
            'method' => $this->method,
            'notes' => $this->notes,
            'proof_disk' => $this->proofDisk,
            'proof_path' => $this->proofPath,
            'proof_original_name' => $this->proofOriginalName,
            'proof_mime_type' => $this->proofMimeType,
            'proof_size' => $this->proofSize,
        ];
    }
}
