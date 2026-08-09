<?php

return [
    'default_channels' => ['in_app', 'email'],

    'categories' => [
        'payments',
        'tickets',
        'announcements',
        'approvals',
        'events',
        'violations',
    ],

    'channels' => [
        'email',
        'in_app',
        'push',
        'sms',
        'whatsapp',
    ],

    'drivers' => [
        'email' => Packages\Notifications\Services\Channels\EmailNotificationChannel::class,
        'in_app' => Packages\Notifications\Services\Channels\InAppNotificationChannel::class,
        'push' => Packages\Notifications\Services\Channels\PushNotificationChannel::class,
        'sms' => Packages\Notifications\Services\Channels\SmsNotificationChannel::class,
        'whatsapp' => Packages\Notifications\Services\Channels\WhatsAppNotificationChannel::class,
    ],

    'queue' => env('NOTIFICATIONS_QUEUE', 'notifications'),
];
