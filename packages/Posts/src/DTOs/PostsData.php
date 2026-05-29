<?php

namespace Packages\Posts\DTOs;

use App\DTOs\DataTransferObject;

readonly class PostsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}