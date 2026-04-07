<?php

return [
    'system_password' => env('MESSAGING_SYSTEM_PASSWORD'),
    'retention_windows' => [40, 60, 90, 120],
    'report_reaction_defaults' => [
        'phone' => [
            'enabled' => true,
            'threshold' => 3,
            'action' => 'warning',
        ],
        'email' => [
            'enabled' => true,
            'threshold' => 3,
            'action' => 'warning',
        ],
        'card' => [
            'enabled' => true,
            'threshold' => 1,
            'action' => 'freeze',
        ],
    ],
];
