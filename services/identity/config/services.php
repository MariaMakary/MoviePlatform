<?php

return [
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => secret('google_client_secret'),
        'redirect' => rtrim(env('APP_URL', 'http://localhost:8001'), '/').'/api/auth/google/callback',
    ],

    'github' => [
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => secret('github_client_secret'),
        'redirect' => rtrim(env('APP_URL', 'http://localhost:8001'), '/').'/api/auth/github/callback',
    ],
];
