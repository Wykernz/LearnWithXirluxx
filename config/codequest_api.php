<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Stack API & Stateless JWT Configuration (Server-Side Only)
    |--------------------------------------------------------------------------
    */
    'jwt_secret' => env('CODEQUEST_JWT_SECRET', ''),
    'jwt_issuer' => env('CODEQUEST_JWT_ISSUER', 'codequest-laravel'),
    'jwt_audience' => env('CODEQUEST_JWT_AUDIENCE', 'codequest-services'),
    'jwt_ttl_minutes' => (int) env('CODEQUEST_JWT_TTL_MINUTES', 60),

    'webhook_secret' => env('CODEQUEST_INTERNAL_WEBHOOK_SECRET', ''),

    'cors_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CODEQUEST_CORS_ORIGINS', 'http://localhost:3000,http://127.0.0.1:3000,http://localhost:8000')),
    ))),
];
