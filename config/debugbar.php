<?php

return [
    'enabled' => env('APP_ENV') === 'local',
    'inject' => true,
    'except' => [
        'api/*',
    ],
];
