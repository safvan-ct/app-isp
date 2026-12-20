<?php

// The websites that may call the API, such as "https://example.com,https://www.example.com": no path.
// Empty: everybody may. App\Http\Middleware\OnlyFromWebsite uses the same list.
$websites = array_values(array_filter(array_map(
    fn($url) => strtolower(rtrim(trim($url), '/')),
    explode(',', (string) env('WEBSITE_URLS'))
)));

return [
    'paths'                    => ['api/*'],
    'allowed_methods'          => ['GET'],
    'allowed_origins'          => $websites ?: ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers'          => ['*'],
    'exposed_headers'          => [],
    'max_age'                  => 86400,
    'supports_credentials'     => false,
];
