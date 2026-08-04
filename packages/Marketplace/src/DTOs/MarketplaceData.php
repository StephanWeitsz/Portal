<?php

namespace Packages\Marketplace\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class MarketplaceData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
        public ?int $community_post_id = null,
        public ?int $user_id = null,
        public ?string $note = null,
    ) {}
}
