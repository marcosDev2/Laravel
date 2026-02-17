<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Repositories\Auth\AuthRepository;
use App\Services\Auth\AuthTokenService;
use Illuminate\Validation\ValidationException;

class RefreshTokenAction
{
    public function __construct(
        private readonly AuthRepository $repository,
        private readonly AuthTokenService $tokenService,
    ) {
    }

    public function execute(string $refreshToken): array
    {
        $token = $this->repository->findRefreshToken($refreshToken);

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

        if (!$user->status) {
            $token->delete();

            throw ValidationException::withMessages([
                'refresh_token' => ['Usuário inativo.'],
            ]);
        }

        $token->delete();

        return $this->tokenService->issueTokenPair($user);
    }
}
