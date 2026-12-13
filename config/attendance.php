<?php

return [
    // Entries older than this many days can no longer be corrected.
    'correction_window_days' => (int) env('ATTENDANCE_CORRECTION_WINDOW_DAYS', 30),
    'login_max_attempts' => 5,
];
