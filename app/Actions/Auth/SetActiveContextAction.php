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
        $currentAccessToken = PersonalAccessToken::fromAccessToken($user->currentAccessToken());

        return $this->executeWithTokens($user, $payload, $currentAccessToken, $refreshToken);
    }

    public function executeWithTokens(
        User $user,
        array $payload,
        ?PersonalAccessToken $currentAccessToken = null,
        ?string $refreshToken = null,
    ): array {
        $clientType = $this->resolveClientType($user, $refreshToken);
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

        $this->revokeCurrentTokens($user, $currentAccessToken, $refreshToken);

        return $this->tokenService->issueTokenPair(
            $user,
            $contexto,
            [
                'client_type' => $clientType,
                'cadastro_app' => $this->repository->getUserData($user)['cadastro_app'],
                'termos_uso' => $this->termsOfUseService->summaryForUser($user),
                'contexto_login' => $this->contextService->buildContextPayloadForClient(
                    $user,
                    $clientType,
                    $contexto['contexto_tipo_pessoa'],
                    $contexto['contexto_pessoa_uuid'],
                ),
            ],
            $clientType,
        );
    }

    private function revokeCurrentTokens(
        User $user,
        ?PersonalAccessToken $currentAccessToken,
        ?string $refreshToken,
    ): void
    {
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

    private function resolveClientType(User $user, ?string $refreshToken): string
    {
        $currentAccessToken = PersonalAccessToken::fromAccessToken($user->currentAccessToken());

        if ($currentAccessToken instanceof PersonalAccessToken) {
            return $currentAccessToken->clientType();
        }

        if (! $refreshToken) {
            return PersonalAccessToken::CLIENT_TYPE_WEB;
        }

        $refreshTokenModel = $this->repository->findRefreshToken($refreshToken);

        if ($refreshTokenModel instanceof PersonalAccessToken) {
            return $refreshTokenModel->clientType();
        }

        return PersonalAccessToken::CLIENT_TYPE_WEB;
    }
}
