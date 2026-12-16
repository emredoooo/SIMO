<?php

return [
    'wa_bot' => [
        'url' => env('WA_BOT_URL', 'http://127.0.0.1:3001'),
        'api_key' => env('WA_BOT_API_KEY', 'simo-secret-key'),
        'timeout' => (int) env('WA_BOT_TIMEOUT', 10),
    ],
];
