<?php

namespace Packages\Notifications\DTOs;

use App\DTOs\DataTransferObject;

readonly class NotificationPreferencesData extends DataTransferObject
{
    public function __construct(
        public array $preferences = [],
    ) {}
}
