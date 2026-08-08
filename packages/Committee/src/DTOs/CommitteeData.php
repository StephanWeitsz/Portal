<?php

namespace Packages\Committee\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class CommitteeData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
        public ?int $user_id = null,
        public ?string $portfolio = null,
        public ?int $assigned_by = null,
        public ?string $notes = null,
    ) {}
}
