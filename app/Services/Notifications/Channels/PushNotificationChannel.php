<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationLog;
use App\Services\Notifications\NotificationDeliveryResult;

class PushNotificationChannel implements NotificationChannel
{
    public function send(NotificationLog $log): NotificationDeliveryResult
    {
        return NotificationDeliveryResult::skipped('Push provider is not configured yet.');
    }
}
