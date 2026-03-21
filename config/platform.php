<?php

return [
    'backoffice' => [
        'path' => env('BACKOFFICE_PATH', 'backoffice'),
        'session_limit' => (int) env('BACKOFFICE_SESSION_LIMIT', 2),
    ],
    'debugbar' => [
        'production_enabled' => (bool) env('DEBUGBAR_PRODUCTION_ENABLED', false),
    ],
    'api' => [
        'prefix' => env('API_PREFIX', 'api'),
        'version' => env('API_VERSION', 'v1'),
    ],
];
