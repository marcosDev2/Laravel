<?php

namespace App\Http\Middleware;

use App\Actions\Lancamento\Support\IntegracaoAcessoProdutoPreset;
use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\Models\Auth\PersonalAccessToken;
use App\Models\Lancamento\IntegracaoAcesso;
use App\Models\User;
use App\Repositories\Lancamento\IntegracaoAcessoRepository;
use App\Repositories\Lancamento\IntegracaoTokenRepository;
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
        private readonly IntegracaoAcessoRepository $integracaoAcessoRepository,
        private readonly IntegracaoTokenRepository $repository,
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

        $bearerToken = $this->bearerToken($request);
        $sanctumToken = PersonalAccessToken::findToken($bearerToken);
        $tokenable = $sanctumToken?->tokenable;

        if ($tokenable instanceof User) {
            if ($sanctumToken->expires_at !== null && $sanctumToken->expires_at->isPast()) {
                throw new HttpException(401, 'Token invalido.');
            }

            $request->setUserResolver(static fn () => $tokenable->withAccessToken($sanctumToken));
            $request->attributes->set(self::REQUEST_ATTRIBUTE, CiotAuthContext::sanctum($tokenable->uuid));

            return $next($request);
        }

        if ($tokenable instanceof IntegracaoAcesso) {
            if ($sanctumToken->expires_at !== null && $sanctumToken->expires_at->isPast()) {
                throw new HttpException(401, 'Token invalido.');
            }

            $acesso = $this->integracaoAcessoRepository->findByUuidOrFail($tokenable->uuid);

            if (! $acesso->ativo) {
                throw new HttpException(403, 'Acesso de integracao inativo.');
            }

            $produtoCodigoNormalizado = IntegracaoAcessoProdutoPreset::normalize($produtoCodigo);
            $produtoCodigoAcesso = IntegracaoAcessoProdutoPreset::normalize($acesso->produto?->codigo);

            if ($produtoCodigoAcesso !== $produtoCodigoNormalizado || ! $sanctumToken->can($ability)) {
                throw new HttpException(403, 'Token sem acesso ao produto solicitado.');
            }

            $contratanteRntrc = preg_replace('/\D/', '', (string) ($acesso->transportadora?->rntrc ?? ''));

            if ($contratanteRntrc === '') {
                throw new HttpException(403, 'Acesso de integracao invalido para o produto.');
            }

            $request->attributes->set(
                self::REQUEST_ATTRIBUTE,
                CiotAuthContext::integration(
                    integracaoAcessoUuid: $acesso->uuid,
                    integracaoTokenUuid: null,
                    contratanteTransportadoraUuid: $acesso->pessoa_uuid,
                    contratanteCpfCnpj: preg_replace('/\D/', '', (string) ($acesso->transportadora?->pessoa?->cpf_cnpj ?? '')) ?: null,
                    contratanteRntrc: $contratanteRntrc,
                    emitenteUuids: $this->integracaoAcessoRepository->emitenteUuids($acesso->uuid),
                )
            );

            return $next($request);
        }

        if ($sanctumToken instanceof PersonalAccessToken) {
            throw new HttpException(401, 'Token invalido.');
        }

        $produtoCodigo = IntegracaoAcessoProdutoPreset::normalize($produtoCodigo);
        $integracaoToken = $this->repository->findByPlainTextToken($bearerToken);

        if ($integracaoToken === null) {
            throw new HttpException(401, 'Token invalido.');
        }

        if (! $integracaoToken->ativo || $integracaoToken->invalidated_at !== null) {
            throw new HttpException(403, 'Acesso de integracao inativo.');
        }

        $produtoUuid = $this->repository->produtoUuidByCodigo($produtoCodigo);

        if ($produtoUuid === null || ! $this->repository->tokenHasProduto($integracaoToken->uuid, $produtoUuid)) {
            throw new HttpException(403, 'Token sem acesso ao produto solicitado.');
        }

        $contratanteRntrc = preg_replace('/\D/', '', (string) ($integracaoToken->transportadora?->rntrc ?? ''));

        if ($contratanteRntrc === '') {
            throw new HttpException(403, 'Acesso de integracao invalido para o produto.');
        }

        $this->repository->markUsed($integracaoToken->uuid);

        $request->attributes->set(
            self::REQUEST_ATTRIBUTE,
            CiotAuthContext::integration(
                integracaoAcessoUuid: null,
                integracaoTokenUuid: $integracaoToken->uuid,
                contratanteTransportadoraUuid: $integracaoToken->pessoa_uuid_transportadora,
                contratanteCpfCnpj: preg_replace('/\D/', '', (string) ($integracaoToken->transportadora?->pessoa?->cpf_cnpj ?? '')) ?: null,
                contratanteRntrc: $contratanteRntrc,
                emitenteUuids: [],
            )
        );

        return $next($request);
    }

    private function bearerToken(Request $request): string
    {
        $bearerToken = $request->bearerToken();

        if (! $bearerToken) {
            throw new HttpException(401, 'Token invalido.');
        }

        return $bearerToken;
    }
}
