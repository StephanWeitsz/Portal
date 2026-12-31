<?php

use Laravel\Telescope\Http\Middleware\Authorize;
use Laravel\Telescope\Watchers\MailWatcher;

return [
    // Only record mail when the non-delivering test transport is selected.
    'enabled' => env('TELESCOPE_ENABLED', false) === true && env('MAIL_MAILER') === 'array',
    'admin_email' => env('TELESCOPE_ADMIN_EMAIL', env('INITIAL_ADMIN_EMAIL')),
    'middleware' => ['web', 'auth', Authorize::class],
    'watchers' => [
        MailWatcher::class => true,
    ],
];
