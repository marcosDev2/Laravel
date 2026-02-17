<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\Auth\AuthTokenService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class LoginAction
{
    public function __construct(
        private readonly AuthTokenService $tokenService,
    ) {
    }

    public function execute(array $credentials): array
    {
        $credentials = [
            'cpf' => preg_replace('/\D/', '', $credentials['cpf'] ?? ''),
            'password' => $credentials['password'] ?? '',
            'status' => true,
        ];

        if (!Auth::attempt($credentials)) {
            throw new UnauthorizedHttpException('Bearer', 'Credenciais inválidas.');
        }

        /** @var User $user */
        $user = Auth::user();

        return $this->tokenService->issueTokenPair($user);
    }
}
