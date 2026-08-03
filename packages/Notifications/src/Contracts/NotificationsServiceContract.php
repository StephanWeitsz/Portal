<?php

namespace Packages\Notifications\Contracts;

use App\Models\User;
use Packages\Notifications\DTOs\NotificationPreferencesData;

interface NotificationsServiceContract
{
    public function moduleName(): string;

    public function preferencesFor(User $user): array;

    public function updatePreferences(User $user, NotificationPreferencesData $data): void;
}
