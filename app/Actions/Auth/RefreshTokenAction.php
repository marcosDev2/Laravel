<?php

namespace App\Actions\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;
use App\Repositories\Auth\AuthRepository;
use App\Services\Auth\AuthTokenService;
use App\Services\Auth\TermsOfUseService;
use App\Services\Auth\UserAuthContextService;
use Illuminate\Validation\ValidationException;

class RefreshTokenAction
{
    public function __construct(
        private readonly AuthRepository $repository,
        private readonly AuthTokenService $tokenService,
        private readonly TermsOfUseService $termsOfUseService,
        private readonly UserAuthContextService $contextService,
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

        if (!$user->ativo) {
            $token->delete();

            throw ValidationException::withMessages([
                'refresh_token' => ['Usuário inativo.'],
            ]);
        }

        $contexto = $this->validatedTokenContext($user, $token);

        $token->delete();

        $userData = $this->repository->getUserData($user);

        return $this->tokenService->issueTokenPair(
            $user,
            $contexto,
            [
                'cadastro_app' => $userData['cadastro_app'],
                'termos_uso' => $this->termsOfUseService->summaryForUser($user),
                'contexto_login' => $this->contextService->buildContextPayload(
                    $user,
                    $contexto['contexto_tipo_pessoa'] ?? null,
                    $contexto['contexto_pessoa_uuid'] ?? null,
                ),
            ],
        );
    }

    private function validatedTokenContext(User $user, PersonalAccessToken $token): ?array
    {
        $contextoTipoPessoa = $token->contexto_tipo_pessoa;
        $contextoPessoaUuid = $token->contexto_pessoa_uuid;

        if (!$token->hasContextoAtivo()) {
            return null;
        }

        if (!$this->contextService->hasValidContext($user, $contextoTipoPessoa, $contextoPessoaUuid)) {
            $token->delete();

            throw ValidationException::withMessages([
                'contexto_login' => ['O contexto de acesso selecionado não está mais disponível.'],
            ]);
        }

        return [
            'contexto_tipo_pessoa' => $contextoTipoPessoa,
            'contexto_pessoa_uuid' => $contextoPessoaUuid,
        ];
    }
}
