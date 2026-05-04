<?php

namespace App\Http\Middleware;

use App\Models\Auth\PersonalAccessToken;
use App\Services\Auth\UserAuthContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAuthContext
{
    private array $allowedRoutes = [
        'auth/login',
        'auth/refresh',
        'auth/logout',
        'auth/me',
        'auth/contextos-disponiveis',
        'auth/contexto-ativo',
        'shared/mobile-upload-sessions/*',
        'mobile-register-init/cadastro-reprovado/*',
        'notificacaoFirebase/*',
    ];

    public function __construct(
        private readonly UserAuthContextService $contextService,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $this->isAllowedRoute($request)) {
            return $next($request);
        }

        $token = PersonalAccessToken::fromAccessToken($user->currentAccessToken())
            ?: $this->currentToken($request);

        if ($token === null) {
            return $next($request);
        }

        if ($token->isMobileClient()) {
            return $next($request);
        }

        $contexto = $this->contextService->extractTokenContext($token);

        if ($this->contextService->hasValidContext(
            $user,
            $contexto['contexto_tipo_pessoa'],
            $contexto['contexto_pessoa_uuid'],
        )) {
            return $next($request);
        }

        $message = $this->contextService->tokenHasStoredContext($token)
            ? 'O contexto de acesso selecionado não está mais disponível.'
            : 'Selecione um contexto de acesso antes de continuar.';

        return response()->json([
            'message' => $message,
            'contexto_pendente' => true,
        ], Response::HTTP_FORBIDDEN);
    }

    private function isAllowedRoute(Request $request): bool
    {
        $path = preg_replace('#^api/#', '', $request->path());

        foreach ($this->allowedRoutes as $pattern) {
            if (fnmatch($pattern, $path)) {
                return true;
            }
        }

        return false;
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
