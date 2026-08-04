<?php

namespace Packages\Posts\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class PostsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}