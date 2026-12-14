<?php

return [
    'enabled' => env('ERROR_TRACKER_ENABLED'),
    'retention_days' => (int) env('ERROR_TRACKER_RETENTION_DAYS', 90),
];
