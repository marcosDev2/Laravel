<?php

namespace App\Http\Middleware;

use App\Actions\Lancamento\Support\IntegracaoAcessoProdutoPreset;
use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\Models\Auth\PersonalAccessToken;
use App\Models\Lancamento\IntegracaoAcesso;
use App\Models\User;
use App\Repositories\Lancamento\IntegracaoAcessoRepository;
use App\Services\Lancamento\IntegrationRequestAuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class IntegracaoAcessoAuthenticate
{
    public const REQUEST_ATTRIBUTE = 'integracao_auth_context';

    public function __construct(
        private readonly IntegracaoAcessoRepository $repository,
        private readonly IntegrationRequestAuditLogger $auditLogger,
    ) {
    }

    public function handle(Request $request, Closure $next, string $produtoCodigo, string $ability): Response
    {
        $user = Auth::guard('sanctum')->user() ?? Auth::user();

        $this->auditLogger->logRequestEntry(
            $request,
            $produtoCodigo,
            $ability,
            $user instanceof User ? $user : null,
        );

        if ($user instanceof User) {
            $request->setUserResolver(static fn () => $user);
            $request->attributes->set(self::REQUEST_ATTRIBUTE, CiotAuthContext::sanctum($user->uuid));

            return $next($request);
        }

        $token = $this->resolveToken($request);
        $tokenable = $token->tokenable;

        if ($tokenable instanceof User) {
            $request->setUserResolver(static fn () => $tokenable->withAccessToken($token));
            $request->attributes->set(self::REQUEST_ATTRIBUTE, CiotAuthContext::sanctum($tokenable->uuid));

            return $next($request);
        }

        if (! $tokenable instanceof IntegracaoAcesso) {
            throw new HttpException(401, 'Token invalido.');
        }

        $produtoCodigo = IntegracaoAcessoProdutoPreset::normalize($produtoCodigo);
        $tokenProdutoCodigo = IntegracaoAcessoProdutoPreset::normalize($tokenable->produto?->codigo);

        if (! $tokenable->ativo) {
            throw new HttpException(403, 'Acesso de integracao inativo.');
        }

        if ($tokenProdutoCodigo !== $produtoCodigo) {
            throw new HttpException(403, 'Token sem acesso ao produto solicitado.');
        }

        if (! $this->tokenHasAbility($token, $ability)) {
            throw new HttpException(403, 'Token sem acesso permitido para esta rota.');
        }

        $contratanteRntrc = preg_replace('/\D/', '', (string) data_get($tokenable->parametros ?? [], 'contratante_rntrc', ''));

        if ($contratanteRntrc === '') {
            throw new HttpException(403, 'Acesso de integracao invalido para o produto.');
        }

        $token->forceFill(['last_used_at' => now()])->save();

        $request->attributes->set(
            self::REQUEST_ATTRIBUTE,
            CiotAuthContext::integration(
                integracaoAcessoUuid: $tokenable->uuid,
                contratanteTransportadoraUuid: $tokenable->transportadora_uuid,
                contratanteCpfCnpj: preg_replace('/\D/', '', (string) ($tokenable->transportadora?->pessoa?->cpf_cnpj ?? '')) ?: null,
                contratanteRntrc: $contratanteRntrc,
                emitenteUuids: $this->repository->emitenteUuids($tokenable->uuid),
            )
        );

        return $next($request);
    }

    private function resolveToken(Request $request): PersonalAccessToken
    {
        $bearerToken = $request->bearerToken();

        if (! $bearerToken) {
            throw new HttpException(401, 'Token invalido.');
        }

        $token = PersonalAccessToken::findToken($bearerToken);

        if (! $token instanceof PersonalAccessToken) {
            throw new HttpException(401, 'Token invalido.');
        }

        if ($token->expires_at !== null && $token->expires_at->isPast()) {
            throw new HttpException(401, 'Token invalido.');
        }

        return $token;
    }

    private function tokenHasAbility(PersonalAccessToken $token, string $ability): bool
    {
        $abilities = is_array($token->abilities) ? $token->abilities : [];

        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }
}
