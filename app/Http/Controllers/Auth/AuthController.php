<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\LoginAction;
use App\Actions\Auth\MePermissoesAction;
use App\Actions\Auth\LogoutAction;
use App\Actions\Auth\RefreshTokenAction;
use App\Actions\Auth\SyncPermissoesDesignAction;
use App\Actions\Auth\SyncPermissoesDesignNegadasAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\SyncPermissoesDesignRequest;
use App\Http\Requests\Auth\SyncPermissoesDesignNegadasRequest;
use App\Repositories\Auth\AuthRepository;
use App\Services\Auth\AuthTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthRepository $repository,
        private readonly LoginAction $loginAction,
        private readonly MePermissoesAction $mePermissoesAction,
        private readonly RefreshTokenAction $refreshAction,
        private readonly LogoutAction $logoutAction,
        private readonly AuthTokenService $tokenService,
        private readonly SyncPermissoesDesignAction $syncDesignAction,
        private readonly SyncPermissoesDesignNegadasAction $syncDesignNegadasAction,
    ) {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->loginAction->execute($request->validated());

        return $this->respondWithCookies($result);
    }

    public function refresh(Request $request): JsonResponse
    {
        $refreshToken = $request->cookie(config('auth.cookie.refresh_name', 'refresh_token'));

        if (!$refreshToken) {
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
        return response()->json(
            $this->repository->getUserData($request->user()),
            Response::HTTP_OK
        );
    }

    public function mePermissoes(Request $request): JsonResponse
    {
        return response()->json(
            $this->mePermissoesAction->execute($request->user()),
            Response::HTTP_OK
        );
    }

    public function syncPermissoesDesign(string $usuarioId, SyncPermissoesDesignRequest $request): JsonResponse
    {
        $result = $this->syncDesignAction->execute($usuarioId, $request->validated('permissao_design_uuids'));
        return response()->json($result, Response::HTTP_OK);
    }

    public function syncPermissoesDesignNegadas(string $usuarioId, SyncPermissoesDesignNegadasRequest $request): JsonResponse
    {
        $result = $this->syncDesignNegadasAction->execute($usuarioId, $request->validated('permissao_design_uuids'));
        return response()->json($result, Response::HTTP_OK);
    }

    private function respondWithCookies(array $result): JsonResponse
    {
        $response = response()->json($result['json'], Response::HTTP_OK);

        foreach ($result['cookies'] as $cookie) {
            $response->withCookie($cookie);
        }

        return $response;
    }
}
