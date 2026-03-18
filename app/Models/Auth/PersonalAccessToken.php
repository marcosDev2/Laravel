<?php

namespace App\Models\Auth;

use Laravel\Sanctum\TransientToken;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $table = 'auth.personal_access_tokens';

    protected $casts = [
        'abilities' => 'json',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function hasContextoAtivo(): bool
    {
        return filled($this->contexto_tipo_pessoa) && filled($this->contexto_pessoa_uuid);
    }

    public static function fromAccessToken(mixed $token): ?self
    {
        if ($token instanceof self) {
            return $token;
        }

        if ($token instanceof TransientToken) {
            return null;
        }

        return null;
    }
}
