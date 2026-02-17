<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\LoginAction;
use App\Actions\Auth\LogoutAction;
use App\Actions\Auth\RefreshTokenAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Repositories\Auth\AuthRepository;
use App\Services\Auth\AuthTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthRepository $repository,
        private readonly LoginAction $loginAction,
        private readonly RefreshTokenAction $refreshAction,
        private readonly LogoutAction $logoutAction,
        private readonly AuthTokenService $tokenService,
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
            return response()->json(['message' => 'Refresh token não encontrado.'], 401);
        }

        $result = $this->refreshAction->execute($refreshToken);

        return $this->respondWithCookies($result);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->logoutAction->execute($request->user());

        $response = response()->json(['message' => 'Logout realizado com sucesso.']);

        foreach ($this->tokenService->forgetCookies() as $cookie) {
            $response->withCookie($cookie);
        }

        return $response;
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(
            $this->repository->getUserData($request->user())
        );
    }

    private function respondWithCookies(array $result): JsonResponse
    {
        $response = response()->json($result['json']);

        foreach ($result['cookies'] as $cookie) {
            $response->withCookie($cookie);
        }

        return $response;
    }
}