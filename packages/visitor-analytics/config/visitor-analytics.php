<?php

return [
    'enabled' => env('VISITOR_ANALYTICS_ENABLED', true),

    'retention_days' => (int) env('VISITOR_ANALYTICS_RETENTION_DAYS', 180),

    'active_window_minutes' => (int) env('VISITOR_ANALYTICS_ACTIVE_WINDOW_MINUTES', 5),

    'cache_ttl_seconds' => (int) env('VISITOR_ANALYTICS_CACHE_TTL_SECONDS', 60),

    'admin_middleware' => ['web', 'auth', 'permission:analytics.view'],

    'admin_prefix' => env('VISITOR_ANALYTICS_ADMIN_PREFIX', 'admin/analytics'),

    'ignored_paths' => [
        'login',
        'logout',
        'register',
        'logins',
        'memberVerify',
        'providerVerify',
        'agentVerify',
        'memberOTP',
        'providerOTP',
        'agentOTP',
        'otp',
        'password/*',
        'email/*',
        'telescope*',
        'livewire/*',
        'admin/analytics*',
        'storage/*',
        'build/*',
        'dist/*',
        'css/*',
        'js/*',
        'sass/*',
        'assets/*',
        'vendor/*',
        'pwa/*',
        'favicon.ico',
        'favicon.svg',
        'robots.txt',
        'sw.js',
        'manifest.json',
    ],

    'ignored_route_names' => [
        'login',
        'logout',
        'register',
        'password.*',
        'verification.*',
        'visitor-analytics.*',
        'telescope',
        'livewire.*',
    ],
];
