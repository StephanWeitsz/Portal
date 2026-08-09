<?php

namespace Packages\Notifications\Services\Channels;

use Packages\Notifications\Models\NotificationLog;
use Packages\Notifications\Services\NotificationDeliveryResult;

interface NotificationChannel
{
    public function send(NotificationLog $log): NotificationDeliveryResult;
}
