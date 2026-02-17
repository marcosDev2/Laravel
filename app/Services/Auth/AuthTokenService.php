<?php

namespace App\Services\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthTokenService
{
    public function register(array $data): array
    {
        $user = User::create([
            'cpf' => preg_replace('/\D/', '', $data['cpf'] ?? ''),
            'senha' => $data['password'] ?? '',
            'email' => strtolower($data['email'] ?? ''),
            'nome' => $data['nome'] ?? null,
            'status' => $data['status'] ?? true,
            'pessoa_id' => $data['pessoa_id'] ?? null,
        ]);

        return $this->issueTokenPair($user);
    }
    public function login(array $credentials): array
    {
        $credentials = [
            'cpf' => preg_replace('/\D/', '', $credentials['cpf'] ?? ''),
            'password' => $credentials['password'] ?? '',
            'status' => true,
        ];

        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'cpf' => ['Credenciais invalidas.']
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        return $this->issueTokenPair($user);
    }

    public function refresh(string $refreshToken): array
    {
        $token = PersonalAccessToken::findToken($refreshToken);

        if (!$token) {
            throw ValidationException::withMessages([
                'refresh_token' => ['Refresh token invalido.'],
            ]);
        }

        if (!$token->can('refresh')) {
            throw ValidationException::withMessages([
                'refresh_token' => ['Token não possui permissão de refresh.'],
            ]);
        }

        if ($token->expires_at && $token->expires_at->isPast()) {
            $token->delete();

            throw ValidationException::withMessages([
                'refresh_token' => ['Refresh token expirado.'],
            ]);
        }

        /** @var User $user */
        $user = $token->tokenable;

        $token->delete();

        return $this->issueTokenPair($user);
    }

    public function logout(User $user, bool $allSessions = false): void
    {
        if ($allSessions) {
            $user->tokens()->delete();
            return;
        }

        $user->currentAccessToken()?->delete();
    }

    public function me(User $user): array
    {
        return [
            'id' => $user->id,
            'cpf' => $user->cpf,
            'email' => $user->email,
            'nome' => $user->nome,
            'status' => $user->status,
            'pessoa_id' => $user->pessoa_id,
        ];
    }

    protected function tokenPayload(User $user, string $accessToken, string $refreshToken, int $accessTokenMinute, int $refreshTokenMinute): array
    {
        return [
            'token_type' => 'Bearer',
            'access_token' => $accessToken,
            'expires_in' => $accessTokenMinute * 60,
            'refresh_token' => $refreshToken,
            'refresh_expires_in' => $refreshTokenMinute * 60,
            'user' => $this->me($user),
        ];
    }

    private function issueTokenPair(User $user): array
    {
        $accessTokenMinute = (int) env('AUTH_ACCESS_TOKEN_TTL_MINUTES', 15);
        $refreshTokenMinute = (int) env('AUTH_REFRESH_TOKEN_TTL_MINUTES', 1440);

        $accessToken = $user->createToken(
            'access_token',
            ['access'],
            now()->addMinutes($accessTokenMinute)
        )->plainTextToken;

        $refreshToken = $user->createToken(
            'refresh_token',
            ['refresh'],
            now()->addMinutes($refreshTokenMinute)
        )->plainTextToken;

        return $this->tokenPayload(
            $user,
            $accessToken,
            $refreshToken,
            $accessTokenMinute,
            $refreshTokenMinute
        );
    }
}