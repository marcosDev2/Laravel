<?php

return [
    'documentos_digitais' => [
        'consumo_token' => [
            'ttl_minutes' => (int) env('DIGITAL_CONSUMPTION_TOKEN_TTL_MINUTES', 10),
            'resend_lock_seconds' => (int) env('DIGITAL_CONSUMPTION_TOKEN_RESEND_LOCK_SECONDS', 60),
            'max_attempts' => (int) env('DIGITAL_CONSUMPTION_TOKEN_MAX_ATTEMPTS', 5),
            'length' => (int) env('DIGITAL_CONSUMPTION_TOKEN_LENGTH', 6),
            'return_token_in_response' => filter_var(env('DIGITAL_CONSUMPTION_TOKEN_RETURN_IN_RESPONSE', false), FILTER_VALIDATE_BOOL),
            'test_phone_override' => env('DIGITAL_CONSUMPTION_TOKEN_TEST_PHONE'),
        ],
    ],
];
