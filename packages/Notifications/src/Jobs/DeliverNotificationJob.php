<?php

namespace Packages\Notifications\Jobs;

use Packages\Notifications\Models\NotificationLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class DeliverNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $notificationLogId,
    ) {
    }

    public function handle(): void
    {
        $log = NotificationLog::query()->findOrFail($this->notificationLogId);
        $driverClass = config("notifications.drivers.{$log->channel}");

        if (! $driverClass || ! class_exists($driverClass)) {
            $log->forceFill([
                'status' => NotificationLog::STATUS_FAILED,
                'error' => "No notification driver configured for [{$log->channel}].",
            ])->save();

            return;
        }

        try {
            $result = app($driverClass)->send($log);

            $log->forceFill([
                'status' => $result->status,
                'provider_message_id' => $result->providerMessageId,
                'error' => $result->error,
                'sent_at' => $result->status === NotificationLog::STATUS_SENT ? now() : null,
            ])->save();
        } catch (Throwable $exception) {
            $log->forceFill([
                'status' => NotificationLog::STATUS_FAILED,
                'error' => $exception->getMessage(),
            ])->save();

            throw $exception;
        }
    }
}
