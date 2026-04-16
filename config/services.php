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

    'docusign' => [
        'base_uri' => env('DOCUSIGN_BASE_URI', 'https://demo.docusign.net/restapi'),
        'oauth_base_uri' => env('DOCUSIGN_OAUTH_BASE_URI', 'account-d.docusign.com'),
        'account_id' => env('DOCUSIGN_ACCOUNT_ID'),
        'user_id' => env('DOCUSIGN_USER_ID'),
        'integration_key' => env('DOCUSIGN_INTEGRATION_KEY'),
        'private_key' => env('DOCUSIGN_PRIVATE_KEY'),
        'private_key_path' => env('DOCUSIGN_PRIVATE_KEY_PATH'),
        'jwt_expires_in' => (int) env('DOCUSIGN_JWT_EXPIRES_IN', 3600),
        'contract_storage_disk' => env('PIPELINE_CONTRATO_DISK', env('FILESYSTEM_DISK', 'local')),
    ],

];
