<?php

return [
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'whatsapp' => [
        'driver' => env('WA_API_DRIVER', 'fonnte'), // fonnte | wablas | generic
        'api_url' => env('WA_API_URL', ''),
        'api_token' => env('WA_API_TOKEN', ''),
        'timeout' => (int) env('WA_API_TIMEOUT', 15),
    ],
];
