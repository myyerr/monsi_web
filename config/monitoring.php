<?php

return [
    'adguard' => [
        'url' => env('ADGUARD_URL', 'http://10.5.6.102:8080'),
        'username' => env('ADGUARD_USERNAME', ''),
        'password' => env('ADGUARD_PASSWORD', ''),
    ],
    'mikrotik' => [
        'hotspot_login_url' => env('MIKROTIK_HOTSPOT_URL', 'http://192.168.50.1/login'),
    ],
    'student_email_domain' => env('STUDENT_EMAIL_DOMAIN', 'student.trunojoyo.ac.id'),
    'fcm' => [
        'server_key' => env('FCM_SERVER_KEY', ''),
    ],
];
