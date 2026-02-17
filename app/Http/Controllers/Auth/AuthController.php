<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\AuthTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthTokenService $authTokenService
    ) {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $this->authTokenService->register($request->validated());

        return response()->json($data, 201);
    }
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $this->authTokenService->login($request->validated());

        return response()->json($data);
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $data = $this->authTokenService->refresh($request->validated('refresh_token'));

        return response()->json($data);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authTokenService->logout($request->user());

        return response()->json([
            'message' => 'Logout realizado com sucesso.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(
            $this->authTokenService->me($request->user())
        );
    }
}