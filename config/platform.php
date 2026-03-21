<?php

return [
    'name' => env('PLATFORM_NAME', 'Sabo'),
    'domain' => env('APP_DOMAIN', 'sabo.com'),
    'url' => env('APP_URL', 'http://sabo.com'),
    'signature' => [
        'name' => 'DevCo Solution',
        'url' => 'https://www.devco-solution.online/',
    ],
    'backoffice' => [
        'domain' => env('BACKOFFICE_DOMAIN', 'backoffice.sabo.com'),
        'path' => env('BACKOFFICE_PATH', ''),
        'session_limit' => (int) env('BACKOFFICE_SESSION_LIMIT', 2),
    ],
    'debugbar' => [
        'production_enabled' => (bool) env('DEBUGBAR_PRODUCTION_ENABLED', false),
    ],
    'api' => [
        'prefix' => env('API_PREFIX', 'api'),
        'version' => env('API_VERSION', 'v1'),
    ],
    'seeding' => [
        'backoffice_user_domain' => env('BACKOFFICE_SEED_DOMAIN', env('APP_DOMAIN', 'sabo.com')),
    ],
];
