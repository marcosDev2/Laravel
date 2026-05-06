<?php

return [
    'token_ttl_minutes' => (int) env('MOBILE_REGISTER_TOKEN_TTL_MINUTES', 5),
    'resend_lock_seconds' => (int) env('MOBILE_REGISTER_RESEND_LOCK_SECONDS', 60),
    'return_token_in_response' => filter_var(env('MOBILE_REGISTER_RETURN_TOKEN_IN_RESPONSE', false), FILTER_VALIDATE_BOOL),
    'allowed_routes_by_status' => [
        'P' => [
            'auth/me',
            'auth/logout',
            'shared/mobile-upload-sessions/*',
            'mobile-register-init/*',
            'notificacaoFirebase/*',
        ],
        'R' => [
            'auth/me',
            'auth/logout',
            'shared/mobile-upload-sessions/*',
            'mobile-register-init/cadastro-reprovado/*',
            'mobile-register-init/documentos-requeridos*',
            'notificacaoFirebase/*',
        ],
        'I' => [
            'auth/me',
            'auth/logout',
            'shared/mobile-upload-sessions/*',
            'notificacaoFirebase/*',
        ],
    ],
];
