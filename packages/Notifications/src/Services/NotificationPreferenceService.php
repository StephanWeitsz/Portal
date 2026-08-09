<?php

namespace Packages\Notifications\Services;

use Packages\Notifications\Models\NotificationPreference;
use App\Models\User;
use InvalidArgumentException;

class NotificationPreferenceService
{
    public function enabledChannelsFor(User $user, string $category, ?array $requestedChannels = null): array
    {
        $this->guardCategory($category);

        $channels = $requestedChannels ?: config('notifications.default_channels', ['in_app']);
        $channels = $this->guardChannels($channels);

        $disabled = NotificationPreference::query()
            ->where('user_id', $user->id)
            ->where('category', $category)
            ->whereIn('channel', $channels)
            ->where('enabled', false)
            ->pluck('channel')
            ->all();

        return array_values(array_diff($channels, $disabled));
    }

    public function set(User $user, string $category, string $channel, bool $enabled, array $settings = []): NotificationPreference
    {
        $this->guardCategory($category);
        $this->guardChannels([$channel]);

        return NotificationPreference::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'category' => $category,
                'channel' => $channel,
            ],
            [
                'enabled' => $enabled,
                'settings' => $settings,
            ],
        );
    }

    private function guardCategory(string $category): void
    {
        if (! in_array($category, config('notifications.categories', []), true)) {
            throw new InvalidArgumentException("Unsupported notification category [{$category}].");
        }
    }

    private function guardChannels(array $channels): array
    {
        $configuredChannels = config('notifications.channels', []);

        foreach ($channels as $channel) {
            if (! in_array($channel, $configuredChannels, true)) {
                throw new InvalidArgumentException("Unsupported notification channel [{$channel}].");
            }
        }

        return array_values(array_unique($channels));
    }
}
