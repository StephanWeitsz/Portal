<?php

return [
    // Use * only when the application is accessible through a managed proxy.
    // Only the forwarded HTTPS scheme is trusted, not host or client IP headers.
    'trusted' => env('PORTAL_TRUSTED_PROXIES'),
];
