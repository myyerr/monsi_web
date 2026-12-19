<?php

return [
    'adguard' => [
        'url' => env('ADGUARD_URL', 'http://10.5.6.102:8080'),
        'username' => env('ADGUARD_USERNAME', ''),
        'password' => env('ADGUARD_PASSWORD', ''),
    ],
    'mikrotik' => [
        'hotspot_login_url' => env('MIKROTIK_HOTSPOT_URL', 'http://10.5.6.1/login'),
    ],
    'fcm' => [
        'server_key' => env('FCM_SERVER_KEY', ''),
    ],
];
