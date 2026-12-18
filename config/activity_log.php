<?php

return [
    // How long activity log entries are kept before the daily prune removes them.
    'retention_days' => (int) env('ACTIVITY_LOG_RETENTION_DAYS', 365),
];
