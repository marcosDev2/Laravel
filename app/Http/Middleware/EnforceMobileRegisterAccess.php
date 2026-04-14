<?php

namespace App\Http\Middleware;

use App\Models\Auth\PersonalAccessToken;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceMobileRegisterAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->resolveUser($request);

        if (! $user) {
            return $next($request);
        }

        $profile = $user->mobileRegisterProfile()->first();

        if (! $profile || $profile->status === 'A') {
            return $next($request);
        }

        if ($this->isAllowedForStatus($request, $profile->status)) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Seu cadastro ainda nao permite acesso a esta funcionalidade.',
            'cadastro_app' => [
                'status' => $profile->status,
                'motivo_reprovacao' => $profile->motivo_reprovacao,
                'observacao_analise' => $profile->observacao_analise,
            ],
        ], Response::HTTP_FORBIDDEN);
    }

    private function isAllowedForStatus(Request $request, string $status): bool
    {
        $path = preg_replace('#^api/#', '', $request->path());
        $patterns = config("mobile_register.allowed_routes_by_status.{$status}", []);

        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    private function resolveUser(Request $request): ?User
    {
        $user = $request->user();

        if ($user instanceof User) {
            return $user;
        }

        $token = $this->currentToken($request);

        return $token?->tokenable instanceof User ? $token->tokenable : null;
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
