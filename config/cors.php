<?php

// return [

//     'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout'],

//     'allowed_methods' => ['*'],

//     'allowed_origins' => ['http://localhost:5173', 'http://127.0.0.1:5173', 'http://10.10.95.3:5173'],

//     'allowed_origins_patterns' => [],

//     'allowed_headers' => ['*'],

//     'exposed_headers' => [],

//     'max_age' => 0,

//     'supports_credentials' => true,

// ];


return [

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://10.10.95.3:5173',
    ],

    'allowed_origins_patterns' => [],

    // 'allowed_headers' => ['*'],
    'allowed_headers' => [
        'Authorization', 'Content-Type', 'Accept', 'X-Requested-With', 'X-Idempotency-Key','X-XSRF-TOKEN',
    ],


    // 'exposed_headers' => [],

    'exposed_headers' => [
        'X-RateLimit-Limit', 'X-RateLimit-Remaining', 'Retry-After', 'X-Request-Id',
    ],

    'max_age' => 86400,

    // 'supports_credentials' => true,
    // 'supports_credentials' => false, 
    
];
