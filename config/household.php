<?php

return [
    // Only this exact sender/recipient pair may preview a log-only test invitation.
    'preview_sender' => env('HOUSEHOLD_PREVIEW_SENDER'),
    'preview_recipient' => env('HOUSEHOLD_PREVIEW_RECIPIENT'),
];
