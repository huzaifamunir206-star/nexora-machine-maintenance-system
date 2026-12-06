<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'NEXORA',
        'tagline' => 'Machine Maintenance Control',
        'version' => '1.0.0',
        'timezone' => 'Asia/Karachi',
        'debug' => false,
        'url' => 'http://127.0.0.1:8000',
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'machine_maintenance_alerts',
        'user' => 'mma_app',
        'pass' => 'CHANGE_ME',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name' => 'nexora_maintenance_session',
        'lifetime' => 7200,
        'secure' => false,
    ],

    'pagination' => [
        'per_page' => 12,
    ],

    'alerts' => [
        'default_reminder_days' => 7,
    ],
];
