<?php

return [
    'default_log_name' => env('ACTIVITY_LOGGER_DEFAULT_LOG_NAME', 'default'),
    'activity_model' => Spatie\Activitylog\Models\Activity::class,
    'delete_records_older_than_days' => 365,
];
