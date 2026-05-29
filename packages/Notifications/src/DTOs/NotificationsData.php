<?php

namespace Packages\Notifications\DTOs;

use App\DTOs\DataTransferObject;

readonly class NotificationsData extends DataTransferObject
{
    public function __construct(
        public ?int $id = null,
    ) {
    }
}