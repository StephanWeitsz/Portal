<?php

namespace Packages\Notifications\Services;

use Packages\Notifications\Models\NotificationPreference;
use App\Models\User;
use Packages\Core\Services\BaseService;
use Packages\Notifications\Services\NotificationPreferenceService;
use Packages\Notifications\Contracts\NotificationsServiceContract;
use Packages\Notifications\DTOs\NotificationPreferencesData;

class NotificationsService extends BaseService implements NotificationsServiceContract
{
    public function __construct(private readonly NotificationPreferenceService $preferences) {}

    public function moduleName(): string
    {
        return 'Notifications';
    }

    public function preferencesFor(User $user): array
    {
        $stored = NotificationPreference::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy(fn (NotificationPreference $preference): string => $preference->category.'.'.$preference->channel);

        $matrix = [];
        foreach (config('notifications.categories', []) as $category) {
            foreach (config('notifications.channels', []) as $channel) {
                $preference = $stored->get($category.'.'.$channel);
                $matrix[$category][$channel] = $preference?->enabled ?? in_array($channel, config('notifications.default_channels', []), true);
            }
        }

        return $matrix;
    }

    public function updatePreferences(User $user, NotificationPreferencesData $data): void
    {
        foreach ($this->preferencesFor($user) as $category => $channels) {
            foreach (array_keys($channels) as $channel) {
                $enabled = (bool) data_get($data->preferences, "{$category}.{$channel}", false);
                $this->preferences->set($user, $category, $channel, $enabled);
            }
        }
    }
}
