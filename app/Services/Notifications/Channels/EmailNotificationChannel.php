<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationLog;
use App\Services\Notifications\NotificationDeliveryResult;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailNotificationChannel implements NotificationChannel
{
    public function send(NotificationLog $log): NotificationDeliveryResult
    {
        $recipient = $log->user;

        if (! $recipient || ! $recipient->email) {
            return NotificationDeliveryResult::skipped('Recipient has no email address.');
        }

        try {
            Mail::raw($log->body ?? '', function ($message) use ($log, $recipient) {
                $message->to($recipient->email)->subject($log->subject ?? 'Notification');
            });

            return NotificationDeliveryResult::sent();
        } catch (Throwable $exception) {
            return NotificationDeliveryResult::failed($exception->getMessage());
        }
    }
}
