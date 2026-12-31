<?php

return [
    // Timestamps are stored in UTC. Report days and months are cut in this timezone.
    'timezone' => env('REPORTS_TIMEZONE', 'Asia/Kolkata'),
    'per_page' => 25,
];
