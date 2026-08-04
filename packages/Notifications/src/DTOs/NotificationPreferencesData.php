<?php

namespace Packages\Notifications\DTOs;

use Packages\Core\DTOs\DataTransferObject;

readonly class NotificationPreferencesData extends DataTransferObject
{
    public function __construct(
        public array $preferences = [],
    ) {}
}
