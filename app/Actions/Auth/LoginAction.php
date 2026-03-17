<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\Auth\AuthTokenService;
use App\Services\Auth\UserAuthContextService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class LoginAction
{
    public function __construct(
        private readonly AuthTokenService $tokenService,
        private readonly UserAuthContextService $contextService,
    ) {
    }

    public function execute(array $credentials): array
    {
        $credentials = [
            'cpf' => preg_replace('/\D/', '', $credentials['cpf'] ?? ''),
            'password' => $credentials['password'] ?? '',
            'ativo' => true,
        ];

        if (!Auth::attempt($credentials)) {
            throw new UnauthorizedHttpException('Bearer', 'Credenciais inválidas.');
        }

        /** @var User $user */
        $user = Auth::user();

        $contexto = $this->contextService->autoSelectedContext($user);

        return $this->tokenService->issueTokenPair(
            $user,
            $contexto,
            [
                'contexto_login' => $this->contextService->buildContextPayload(
                    $user,
                    $contexto['contexto_tipo_pessoa'] ?? null,
                    $contexto['contexto_pessoa_uuid'] ?? null,
                ),
            ],
        );
    }
}
