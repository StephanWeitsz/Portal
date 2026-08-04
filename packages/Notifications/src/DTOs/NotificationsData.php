<?php

namespace Packages\Notifications\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class NotificationsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}