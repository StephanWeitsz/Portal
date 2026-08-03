<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationLog;
use App\Services\Notifications\NotificationDeliveryResult;

class InAppNotificationChannel implements NotificationChannel
{
    public function send(NotificationLog $log): NotificationDeliveryResult
    {
        return NotificationDeliveryResult::sent();
    }
}
