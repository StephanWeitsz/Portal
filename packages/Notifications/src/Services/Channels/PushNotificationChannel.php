<?php

namespace Packages\Notifications\Services\Channels;

use Packages\Notifications\Models\NotificationLog;
use Packages\Notifications\Services\NotificationDeliveryResult;

class PushNotificationChannel implements NotificationChannel
{
    public function send(NotificationLog $log): NotificationDeliveryResult
    {
        return NotificationDeliveryResult::skipped('Push provider is not configured yet.');
    }
}
