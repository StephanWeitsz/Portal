<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationLog;
use App\Services\Notifications\NotificationDeliveryResult;

interface NotificationChannel
{
    public function send(NotificationLog $log): NotificationDeliveryResult;
}
