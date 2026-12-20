<?php

// Limits of /api/v1 for each visitor (IP address). 0 switches a limit off.
return [
    'per_minute'    => (int) env('API_PER_MINUTE', 60),
    'per_day'       => (int) env('API_PER_DAY', 1500),

    // Hadiths and verses that one visitor can load in a day. Calls alone do not stop copying: one call can bring 100.
    'texts_per_day' => (int) env('API_TEXTS_PER_DAY', 10000),
];
