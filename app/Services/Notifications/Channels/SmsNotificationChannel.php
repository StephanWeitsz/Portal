<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationLog;
use App\Services\Notifications\NotificationDeliveryResult;

class SmsNotificationChannel implements NotificationChannel
{
    public function send(NotificationLog $log): NotificationDeliveryResult
    {
        return NotificationDeliveryResult::skipped('SMS provider is not configured yet.');
    }
}
