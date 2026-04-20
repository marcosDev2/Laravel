<?php

namespace App\Actions\Auth;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;
use App\Repositories\Auth\AuthRepository;
use App\Services\Auth\AuthTokenService;
use App\Services\Auth\TermsOfUseService;
use App\Services\Auth\UserAuthContextService;
use Illuminate\Validation\ValidationException;

class SetActiveContextAction
{
    public function __construct(
        private readonly AuthRepository $repository,
        private readonly AuthTokenService $tokenService,
        private readonly TermsOfUseService $termsOfUseService,
        private readonly UserAuthContextService $contextService,
    ) {
    }

    public function execute(User $user, array $payload, ?string $refreshToken = null): array
    {
        $contexto = $this->contextService->resolveSelectionContext(
            $user,
            $payload['grupo_uuid'],
            $payload['pessoa_uuid'],
        );

        if ($contexto === null) {
            throw ValidationException::withMessages([
                'contexto_login' => ['A combinação de grupo e pessoa selecionada não está disponível para este usuário.'],
            ]);
        }

        $this->revokeCurrentTokens($user, $refreshToken);

        return $this->tokenService->issueTokenPair(
            $user,
            $contexto,
            [
                'cadastro_app' => $this->repository->getUserData($user)['cadastro_app'],
                'termos_uso' => $this->termsOfUseService->summaryForUser($user),
                'contexto_login' => $this->contextService->buildContextPayload(
                    $user,
                    $contexto['contexto_tipo_pessoa'],
                    $contexto['contexto_pessoa_uuid'],
                ),
            ],
        );
    }

    private function revokeCurrentTokens(User $user, ?string $refreshToken): void
    {
        $currentAccessToken = PersonalAccessToken::fromAccessToken($user->currentAccessToken());

        if ($currentAccessToken !== null) {
            $currentAccessToken->delete();
        }

        if (!$refreshToken) {
            return;
        }

        $refreshTokenModel = $this->repository->findRefreshToken($refreshToken);

        if (!$refreshTokenModel instanceof PersonalAccessToken) {
            return;
        }

        if ((string) $refreshTokenModel->tokenable_id !== (string) $user->uuid) {
            return;
        }

        if (!$refreshTokenModel->can('refresh')) {
            return;
        }

        $refreshTokenModel->delete();
    }
}
