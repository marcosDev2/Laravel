<?php

return [
    'allowed_mimes' => array_values(array_filter(array_map(
        static fn (string $mime) => trim($mime),
        explode(',', (string) env('ARQUIVOS_ALLOWED_MIMES', 'application/pdf,image/jpeg,image/png,image/jpg'))
    ))),

    'max_size_mb' => (int) env('ARQUIVOS_MAX_SIZE_MB', 10),

    'default_private' => (bool) env('ARQUIVOS_DEFAULT_PRIVATE', true),
];
