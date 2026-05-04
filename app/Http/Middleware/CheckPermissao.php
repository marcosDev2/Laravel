<?php

namespace App\Http\Middleware;

use App\Models\Auth\PersonalAccessToken;
use App\Models\Autorizacao\Permissao;
use App\Services\Autorizacao\PermissionRouteService;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissao
{
    public function __construct(
        private readonly PermissaoGrupoAccessService $accessService,
        private readonly PermissionRouteService $permissionRouteService,
    ) {
    }

    protected array $rotasLivres = [
        'auth/*',
        'health',
        'shared/mobile-upload-sessions/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->resolveUser($request);

        if (! $user) {
            return $next($request);
        }

        if ($this->isRotaLivre($request)) {
            return $next($request);
        }

        if (! $user->ativo && ! $this->isRotaLiberadaParaUsuarioInativo($request)) {
            return response()->json([
                'message' => 'Usuário inativo.',
            ], Response::HTTP_FORBIDDEN);
        }

        $base = mb_strtoupper($this->extrairBase($request));
        $metodo = mb_strtoupper($request->method());
        $contextoTipoPessoa = $this->currentContextTipoPessoa($request);

        if ($this->isRotaLivre($request)) {
            return $next($request);
        }

        if ($this->permissionRouteService->shouldSkipRequest($request)) {
            return $next($request);
        }

        if ($this->accessService->currentUserIsRootAdmin()) {
            return $next($request);
        }

        $permissao = Permissao::query()
            ->where('base', $base)
            ->where('metodo', $metodo)
            ->whereNull('campo')
            ->first();

        if (! $permissao) {
            return $next($request);
        }

        $temPermissao = $user->gruposPermissao()
            ->forContextTipoPessoa($contextoTipoPessoa)
            ->whereHas('permissoes', function ($query) use ($permissao) {
                $query->where('autorizacao.permissao.uuid', $permissao->uuid);
            })
            ->exists();

        if (! $temPermissao) {
            return response()->json([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => $base,
                'metodo' => $metodo,
            ], Response::HTTP_FORBIDDEN);
        }

        $negada = $user->permissoesNegadas()
            ->where('autorizacao.permissao.uuid', $permissao->uuid)
            ->exists();

        if ($negada) {
            return response()->json([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => $base,
                'metodo' => $metodo,
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }

    protected function extrairBase(Request $request): string
    {
        return $this->permissionRouteService->extractBase($request->route()?->uri() ?? $request->path());
    }

    protected function isRotaLivre(Request $request): bool
    {
        $path = preg_replace('#^api/#', '', $request->path());

        foreach ($this->rotasLivres as $pattern) {
            if (fnmatch($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    protected function isRotaLiberadaParaUsuarioInativo(Request $request): bool
    {
        $path = preg_replace('#^api/#', '', $request->path());

        return in_array($path, [
            'auth/logout',
        ], true);
    }

    private function currentContextTipoPessoa(Request $request): ?string
    {
        $token = $this->currentToken($request);

        return $token?->contexto_tipo_pessoa ?: null;
    }

    private function resolveUser(Request $request): ?\App\Models\User
    {
        $user = $request->user();

        if ($user instanceof \App\Models\User) {
            return $user;
        }

        $token = $this->currentToken($request);

        return $token?->tokenable instanceof \App\Models\User ? $token->tokenable : null;
    }

    private function currentToken(Request $request): ?PersonalAccessToken
    {
        $bearerToken = $request->bearerToken();

        if (! $bearerToken) {
            return null;
        }

        $token = PersonalAccessToken::findToken($bearerToken);

        return $token instanceof PersonalAccessToken ? $token : null;
    }
}
