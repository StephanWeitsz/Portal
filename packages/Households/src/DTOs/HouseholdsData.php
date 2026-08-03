<?php

namespace Packages\Households\DTOs;

use App\DTOs\DataTransferObject;

readonly class HouseholdsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
        public ?int $property_id = null,
        public ?string $household_name = null,
        public string $payment_status = 'current',
        public ?int $primary_contact_id = null,
        public array $user_ids = [],
        public array $members = [],
    ) {}
}
