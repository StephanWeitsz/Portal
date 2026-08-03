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
        'email' => App\Services\Notifications\Channels\EmailNotificationChannel::class,
        'in_app' => App\Services\Notifications\Channels\InAppNotificationChannel::class,
        'push' => App\Services\Notifications\Channels\PushNotificationChannel::class,
        'sms' => App\Services\Notifications\Channels\SmsNotificationChannel::class,
        'whatsapp' => App\Services\Notifications\Channels\WhatsAppNotificationChannel::class,
    ],

    'queue' => env('NOTIFICATIONS_QUEUE', 'notifications'),
];
