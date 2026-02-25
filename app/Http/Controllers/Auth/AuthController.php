<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\LoginAction;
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

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthRepository $repository,
        private readonly LoginAction $loginAction,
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

    public function mePermissoes(Request $request): JsonResponse
    {
        $user = $request->user();

        // Permissões de rota concedidas via grupos
        $permissoesGrupos = $user->gruposPermissao()
            ->with('permissoes')
            ->get()
            ->pluck('permissoes')
            ->flatten()
            ->unique('uuid');

        // Permissões de rota negadas individualmente
        $negadas = $user->permissoesNegadas()->get();
        $negadasIds = $negadas->pluck('uuid')->toArray();

        // Permissões de rota efetivas = concedidas - negadas
        $permissoesEfetivas = $permissoesGrupos
            ->reject(fn($p) => in_array($p->uuid, $negadasIds))
            ->values()
            ->map(fn($p) => [
                'uuid' => $p->uuid,
                'base' => $p->base,
                'metodo' => $p->metodo,
                'campo' => $p->campo,
            ]);

        // Permissões de design concedidas via grupos
        $designsGrupos = $user->gruposPermissao()
            ->with('permissoesDesign')
            ->get()
            ->pluck('permissoesDesign')
            ->flatten()
            ->unique('uuid');

        // Permissões de design negadas individualmente
        $designsNegadas = $user->permissoesDesignNegadas()->get();
        $designsNegadasIds = $designsNegadas->pluck('uuid')->toArray();

        // Permissões de design efetivas = concedidas - negadas
        $designsEfetivas = $designsGrupos
            ->reject(fn($d) => in_array($d->uuid, $designsNegadasIds))
            ->values()
            ->map(fn($d) => [
                'uuid' => $d->uuid,
                'slug' => $d->slug,
                'modulo' => $d->modulo,
            ]);

        return response()->json([
            'permissoes' => $permissoesEfetivas,
            'negadas' => $negadas->map(fn($p) => [
                'uuid' => $p->uuid,
                'base' => $p->base,
                'metodo' => $p->metodo,
                'campo' => $p->campo,
            ])->values(),
            'designs' => $designsEfetivas,
            'designs_negadas' => $designsNegadas->map(fn($d) => [
                'uuid' => $d->uuid,
                'slug' => $d->slug,
            ])->values(),
        ]);
    }

    public function syncPermissoesDesign(string $usuarioId, SyncPermissoesDesignRequest $request): JsonResponse
    {
        $result = $this->syncDesignAction->execute($usuarioId, $request->validated('permissao_design_uuids'));
        return response()->json($result);
    }

    public function syncPermissoesDesignNegadas(string $usuarioId, SyncPermissoesDesignNegadasRequest $request): JsonResponse
    {
        $result = $this->syncDesignNegadasAction->execute($usuarioId, $request->validated('permissao_design_uuids'));
        return response()->json($result);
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