<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'tmdb' => [
        'image_url' => env('TMDB_IMAGE_URL', 'https://image.tmdb.org/t/p'),
    ],

    'identity' => [
        'url' => env('IDENTITY_URL', 'http://127.0.0.1:8001'),
        'public_url' => rtrim(env('IDENTITY_PUBLIC_URL', 'http://localhost:8001'), '/'),
    ],
    'catalog' => ['url' => env('CATALOG_URL', 'http://127.0.0.1:8002')],
    'engagement' => ['url' => env('ENGAGEMENT_URL', 'http://127.0.0.1:8003')],
    'social' => ['url' => env('SOCIAL_URL', 'http://127.0.0.1:8004')],
    'intelligence' => ['url' => env('INTELLIGENCE_URL', 'http://127.0.0.1:8005')],
    'notification' => ['url' => env('NOTIFICATION_URL', 'http://127.0.0.1:8006')],

];
