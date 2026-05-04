<?php

namespace App\Services\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;
use Laravel\Sanctum\NewAccessToken;
use Symfony\Component\HttpFoundation\Cookie;

class AuthTokenService
{
    /**
     * Emite um par access_token + refresh_token para o usuário.
     * Retorna os dados do JSON + os cookies prontos para attach.
     */
    public function issueTokenPair(
        User $user,
        ?array $contexto = null,
        array $extraJson = [],
        string $clientType = PersonalAccessToken::CLIENT_TYPE_WEB,
    ): array
    {
        $accessTtl = (int) config('auth.token.access_ttl', 15);
        $refreshTtl = (int) config('auth.token.refresh_ttl', 1440);

        $accessToken = $user->createToken(
            'access_token',
            ['access'],
            now()->addMinutes($accessTtl)
        );
        $this->persistTokenMetadata($accessToken, $contexto, $clientType);

        $refreshToken = $user->createToken(
            'refresh_token',
            ['refresh'],
            now()->addMinutes($refreshTtl)
        );
        $this->persistTokenMetadata($refreshToken, $contexto, $clientType);

        return [
            'json' => array_merge([
                'token_type' => 'Bearer',
                'expires_in' => $accessTtl * 60,
                'refresh_expires_in' => $refreshTtl * 60,
                'user' => [
                    // 'id' => $user->uuid,
                    'uuid' => $user->uuid,
                ],
            ], $extraJson),
            'cookies' => [
                $this->makeCookie(
                    config('auth.cookie.access_name', 'access_token'),
                    $accessToken->plainTextToken,
                    $accessTtl
                ),
                $this->makeCookie(
                    config('auth.cookie.refresh_name', 'refresh_token'),
                    $refreshToken->plainTextToken,
                    $refreshTtl
                ),
            ],
        ];
    }

    /**
     * Cria cookies expirados para limpar no logout.
     */
    public function forgetCookies(): array
    {
        return [
            $this->makeCookie(config('auth.cookie.access_name', 'access_token'), '', -1),
            $this->makeCookie(config('auth.cookie.refresh_name', 'refresh_token'), '', -1),
        ];
    }

    protected function makeCookie(string $name, string $value, int $minutes): Cookie
    {
        return new Cookie(
            name: $name,
            value: $value,
            expire: $minutes > 0 ? now()->addMinutes($minutes)->getTimestamp() : 0,
            path: config('auth.cookie.path', '/'),
            domain: config('auth.cookie.domain'),
            secure: config('auth.cookie.secure', true),
            httpOnly: true,
            sameSite: config('auth.cookie.same_site', 'Lax'),
        );
    }

    private function persistTokenMetadata(NewAccessToken $newAccessToken, ?array $contexto, string $clientType): void
    {
        /** @var PersonalAccessToken $token */
        $token = $newAccessToken->accessToken;

        $token->forceFill([
            'contexto_tipo_pessoa' => $contexto['contexto_tipo_pessoa'] ?? null,
            'contexto_pessoa_uuid' => $contexto['contexto_pessoa_uuid'] ?? null,
            'client_type' => $clientType,
        ])->save();
    }
}
