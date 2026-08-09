<?php

namespace Packages\Notifications\Services;

use Packages\Notifications\Jobs\DeliverNotificationJob;
use Packages\Notifications\Models\NotificationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class NotificationService
{
    public function __construct(
        private readonly NotificationPreferenceService $preferences,
    ) {
    }

    public function send(User $recipient, NotificationMessage $message, ?Model $notifiable = null): array
    {
        $channels = $this->preferences->enabledChannelsFor(
            $recipient,
            $message->category,
            $message->channels,
        );

        $logs = [];

        foreach ($channels as $channel) {
            $log = NotificationLog::query()->create([
                'user_id' => $recipient->id,
                'notifiable_type' => $notifiable?->getMorphClass(),
                'notifiable_id' => $notifiable?->getKey(),
                'category' => $message->category,
                'channel' => $channel,
                'subject' => $message->subject,
                'body' => $message->body,
                'payload' => $message->payload,
                'status' => NotificationLog::STATUS_QUEUED,
                'queued_at' => now(),
            ]);

            DeliverNotificationJob::dispatch($log->id)->onQueue(config('notifications.queue', 'notifications'));
            $logs[] = $log;
        }

        return $logs;
    }

    public function sendCategory(
        User $recipient,
        string $category,
        string $subject,
        string $body,
        array $payload = [],
        ?array $channels = null,
        ?Model $notifiable = null,
    ): array {
        return $this->send(
            $recipient,
            NotificationMessage::make($category, $subject, $body, $payload, $channels),
            $notifiable,
        );
    }
}
