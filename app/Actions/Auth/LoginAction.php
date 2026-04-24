<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Repositories\Auth\AuthRepository;
use App\Services\Auth\AuthTokenService;
use App\Services\Auth\TermsOfUseService;
use App\Services\Auth\UserAuthContextService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class LoginAction
{
    public function __construct(
        private readonly AuthRepository $authRepository,
        private readonly AuthTokenService $tokenService,
        private readonly TermsOfUseService $termsOfUseService,
        private readonly UserAuthContextService $contextService,
    ) {
    }

    public function execute(array $credentials): array
    {
        $fcmToken = trim((string) ($credentials['fcm_token'] ?? ''));
        $clientType = (string) ($credentials['client_type'] ?? \App\Models\Auth\PersonalAccessToken::CLIENT_TYPE_WEB);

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

        if ($fcmToken !== '') {
            $user->fill([
                'fcm_token' => $fcmToken,
            ])->save();
            $user = $user->fresh();
        }

        $contexto = $clientType === \App\Models\Auth\PersonalAccessToken::CLIENT_TYPE_MOBILE
            ? null
            : $this->contextService->autoSelectedContext($user);

        $userData = $this->authRepository->getUserData($user);

        return $this->tokenService->issueTokenPair(
            $user,
            $contexto,
            [
                'client_type' => $clientType,
                'cadastro_app' => $userData['cadastro_app'],
                'termos_uso' => $this->termsOfUseService->summaryForUser($user),
                'contexto_login' => $this->contextService->buildContextPayloadForClient(
                    $user,
                    $clientType,
                    $contexto['contexto_tipo_pessoa'] ?? null,
                    $contexto['contexto_pessoa_uuid'] ?? null,
                ),
            ],
            $clientType,
        );
    }
}
