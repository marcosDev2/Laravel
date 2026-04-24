<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\LoginAction;
use App\Actions\Auth\LogoutAction;
use App\Actions\Auth\MePermisosesAction;
use App\Actions\Auth\AcceptTermsOfUseAction;
use App\Actions\Auth\GetCurrentTermsOfUseAction;
use App\Actions\Auth\RefreshTokenAction;
use App\Actions\Auth\ResetPasswordByEmailAction;
use App\Actions\Auth\SendPasswordResetLinkAction;
use App\Actions\Auth\SetActiveContextAction;
use App\Actions\Auth\SyncPermissoesDesignNegadasAction;
use App\Actions\Auth\User\UpdateUserAction;
use App\Actions\Auth\User\UpdateUserPasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EsqueciSenhaRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\AcceptTermsOfUseRequest;
use App\Http\Requests\Auth\RedefinirSenhaRequest;
use App\Http\Requests\Auth\SetActiveContextRequest;
use App\Http\Requests\Auth\SyncPermissoesDesignNegadasRequest;
use App\Http\Requests\Auth\UpdateMeRequest;
use App\Models\Auth\PersonalAccessToken;
use App\Repositories\Auth\AuthRepository;
use App\Services\Auth\AuthTokenService;
use App\Services\Auth\TermsOfUseService;
use App\Services\Auth\UserAuthContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthRepository $repository,
        private readonly LoginAction $loginAction,
        // private readonly MePermissoesAction $mePermissoesAction,
        private readonly GetCurrentTermsOfUseAction $getCurrentTermsOfUseAction,
        private readonly AcceptTermsOfUseAction $acceptTermsOfUseAction,
        private readonly RefreshTokenAction $refreshAction,
        private readonly LogoutAction $logoutAction,
        private readonly SendPasswordResetLinkAction $sendPasswordResetLinkAction,
        private readonly ResetPasswordByEmailAction $resetPasswordByEmailAction,
        private readonly AuthTokenService $tokenService,
        private readonly TermsOfUseService $termsOfUseService,
        private readonly UserAuthContextService $contextService,
        private readonly SetActiveContextAction $setActiveContextAction,
        private readonly SyncPermissoesDesignNegadasAction $syncDesignNegadasAction,
        private readonly UpdateUserAction $updateAction,
        private readonly UpdateUserPasswordAction $updatePasswordAction,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->loginAction->execute($request->validated());

        return $this->respondWithCookies($result);
    }

    public function refresh(Request $request): JsonResponse
    {
        $refreshToken = $this->cookieValue($request, config('auth.cookie.refresh_name', 'refresh_token'));

        if (! $refreshToken) {
            return response()->json(['message' => 'Refresh token não encontrado.'], Response::HTTP_UNAUTHORIZED);
        }

        $result = $this->refreshAction->execute($refreshToken);

        return $this->respondWithCookies($result);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->logoutAction->execute($request->user());

        $response = response()->json(['message' => 'Logout realizado com sucesso.'], Response::HTTP_OK);

        foreach ($this->tokenService->forgetCookies() as $cookie) {
            $response->withCookie($cookie);
        }

        return $response;
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json(
            array_merge(
                $this->repository->getUserData($user),
                [
                    'termos_uso' => $this->termsOfUseService->summaryForUser($user),
                    'client_type' => $this->currentClientType(),
                    'contexto_login' => $this->contextService->buildContextPayloadForClient(
                        $user,
                        $this->currentClientType(),
                        $this->currentToken()?->contexto_tipo_pessoa,
                        $this->currentToken()?->contexto_pessoa_uuid,
                    ),
                ],
            ),
            Response::HTTP_OK
        );
    }

    public function updateMe(UpdateMeRequest $request): JsonResponse
    {
        $user = $this->currentUser($request);
        $data = $request->validated();
        $clientType = $this->currentClientType();
        $contextoLogin = $this->contextService->buildContextPayloadForClient(
            $user,
            $clientType,
            $this->currentToken()?->contexto_tipo_pessoa,
            $this->currentToken()?->contexto_pessoa_uuid,
        );

        if ($clientType !== PersonalAccessToken::CLIENT_TYPE_MOBILE && $contextoLogin['contexto_pendente']) {
            return response()->json([
                'message' => 'Selecione um contexto de acesso antes de continuar.',
                'contexto_pendente' => true,
            ], Response::HTTP_FORBIDDEN);
        }

        $user = $this->updateAction->execute($user->uuid, array_diff_key($data, ['password' => true, 'current_password' => true]));

        if (array_key_exists('password', $data)) {
            $user = $this->updatePasswordAction->execute($user->uuid, $data['password']);
        }

        return response()->json(
            array_merge(
                $this->repository->getUserData($user),
                [
                    'termos_uso' => $this->termsOfUseService->summaryForUser($user),
                    'client_type' => $clientType,
                    'contexto_login' => $contextoLogin,
                ],
            ),
            Response::HTTP_OK
        );
    }

    public function contextosDisponiveis(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json(
            $this->contextService->availableContextsPayload($user),
            Response::HTTP_OK
        );
    }

    public function contextoAtivo(SetActiveContextRequest $request): JsonResponse
    {
        $user = $this->currentUser($request);

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        $refreshToken = $this->cookieValue($request, config('auth.cookie.refresh_name', 'refresh_token'));

        if ($this->currentToken() instanceof PersonalAccessToken) {
            $result = $this->setActiveContextAction->executeWithTokens(
                $user,
                $request->validated(),
                $this->currentToken(),
                $refreshToken,
            );
        } else {
            $result = $this->setActiveContextAction->execute(
                $user,
                $request->validated(),
                $refreshToken,
            );
        }

        return $this->respondWithCookies($result);
    }

    public function mePermissoes(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json(
            $this->mePermissoesAction->execute($user),
            Response::HTTP_OK
        );
    }

    public function termoUsoAtual(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json(
            $this->getCurrentTermsOfUseAction->execute($user),
            Response::HTTP_OK
        );
    }

    public function aceitarTermoUso(AcceptTermsOfUseRequest $request): JsonResponse
    {
        $user = $this->currentUser($request);

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json(
            $this->acceptTermsOfUseAction->execute(
                $user,
                $request->validated(),
            ),
            Response::HTTP_OK
        );
    }

    public function syncPermissoesDesignNegadas(string $usuarioId, SyncPermissoesDesignNegadasRequest $request): JsonResponse
    {
        $result = $this->syncDesignNegadasAction->execute($usuarioId, $request->validated('permissao_design_uuids'));

        return response()->json($result, Response::HTTP_OK);
    }

    public function esqueciSenha(EsqueciSenhaRequest $request): JsonResponse
    {
        $this->sendPasswordResetLinkAction->execute($request->validated('cpf'));

        return response()->json([
            'message' => 'Se o CPF/CNPJ existir e estiver ativo, enviaremos as instruções de redefinição.',
        ], Response::HTTP_OK);
    }

    public function redefinirSenha(RedefinirSenhaRequest $request): JsonResponse
    {
        $this->resetPasswordByEmailAction->execute($request->validated());

        return response()->json([
            'message' => 'Senha redefinida com sucesso.',
        ], Response::HTTP_OK);
    }

    private function respondWithCookies(array $result): JsonResponse
    {
        $response = response()->json($result['json'], Response::HTTP_OK);

        foreach ($result['cookies'] as $cookie) {
            $response->withCookie($cookie);
        }

        return $response;
    }

    private function currentToken(): ?PersonalAccessToken
    {
        $bearerToken = request()->bearerToken()
            ?: $this->cookieValue(request(), config('auth.cookie.access_name', 'access_token'));

        if (! $bearerToken) {
            return null;
        }

        $token = PersonalAccessToken::findToken($bearerToken);

        return $token instanceof PersonalAccessToken ? $token : null;
    }

    private function currentUser(Request $request): ?\App\Models\User
    {
        $user = $request->user();

        if ($user instanceof \App\Models\User) {
            return $user;
        }

        $token = $this->currentToken();

        return $token?->tokenable instanceof \App\Models\User ? $token->tokenable : null;
    }

    private function currentClientType(): string
    {
        return $this->currentToken()?->clientType() ?? PersonalAccessToken::CLIENT_TYPE_WEB;
    }

    private function cookieValue(Request $request, string $cookieName): ?string
    {
        $cookie = $request->cookie($cookieName);

        if (is_string($cookie) && $cookie !== '') {
            return $cookie;
        }

        $header = (string) $request->headers->get('Cookie', '');

        if ($header === '') {
            return null;
        }

        foreach (explode(';', $header) as $pair) {
            [$name, $value] = array_pad(explode('=', trim($pair), 2), 2, null);

            if ($name === $cookieName && is_string($value) && $value !== '') {
                return urldecode($value);
            }
        }

        return null;
    }
}
