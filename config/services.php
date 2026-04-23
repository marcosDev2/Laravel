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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'antt' => [
        'base_url' => env('ANTT_BASE_URL'),
        'timeout' => (int) env('ANTT_TIMEOUT', 30),
        'connect_timeout' => (int) env('ANTT_CONNECT_TIMEOUT', 10),
        'cert_path' => env('ANTT_CERT_PATH'),
        'key_path' => env('ANTT_KEY_PATH'),
        'ca_path' => env('ANTT_CA_PATH'),
        'verify_ssl' => filter_var(env('ANTT_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),
    ],
];
