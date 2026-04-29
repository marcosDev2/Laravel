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
        'ciot_ipef_codigo' => env('CIOT_IPEF_CODIGO'),
        'ciot_sequencial_digitos' => (int) env('CIOT_SEQUENCIAL_DIGITOS', 9),
    ],
    'meta_webhook' => [
        'base_url' => env('URL_WHATS'),
        'jwt_key' => env('JWT_KEY_WEB_HOOK_META'),
        'token_ttl_seconds' => env('META_WEBHOOK_TOKEN_TTL_SECONDS', 86400),
        'timeout' => env('META_WEBHOOK_TIMEOUT_SECONDS', 15),
    ],

    'firebase' => [
        'project_id' => env('FIREBASE_PROJECT_ID'),
        'credentials_path' => env('FIREBASE_CREDENTIALS'),
        'service_account_json' => env('FIREBASE_SERVICE_ACCOUNT_JSON'),
        'token_uri' => env('FIREBASE_TOKEN_URI', 'https://oauth2.googleapis.com/token'),
        'timeout' => env('FIREBASE_TIMEOUT_SECONDS', 15),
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
