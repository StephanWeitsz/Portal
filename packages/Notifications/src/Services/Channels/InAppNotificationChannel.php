<?php

namespace Packages\Notifications\Services\Channels;

use Packages\Notifications\Models\NotificationLog;
use Packages\Notifications\Services\NotificationDeliveryResult;

class InAppNotificationChannel implements NotificationChannel
{
    public function send(NotificationLog $log): NotificationDeliveryResult
    {
        return NotificationDeliveryResult::sent();
    }
}
