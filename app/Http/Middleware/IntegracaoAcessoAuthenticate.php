<?php

namespace App\Http\Middleware;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\Models\User;
use App\Repositories\Lancamento\IntegracaoTokenRepository;
use App\Services\Lancamento\IntegrationAuditContext;
use App\Services\Lancamento\IntegrationAuditLogger;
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
        private readonly IntegracaoTokenRepository $repository,
        private readonly IntegrationRequestAuditLogger $auditLogger,
        private readonly IntegrationAuditLogger $integrationAuditLogger,
        private readonly IntegrationAuditContext $integrationAuditContext,
    ) {
    }

    public function handle(Request $request, Closure $next, string $produtoCodigo, string $ability): Response
    {
        $this->integrationAuditContext->reset();

        $user = Auth::guard('sanctum')->user() ?? Auth::user();

        $this->auditLogger->logRequestEntry(
            $request,
            $produtoCodigo,
            $ability,
            $user instanceof User ? $user : null,
        );

        $audit = $this->integrationAuditLogger->start(
            $request,
            $produtoCodigo,
            $ability,
            $user instanceof User ? $user : null,
        );

        try {
            if ($user instanceof User) {
                throw new HttpException(403, 'Emissao interna de CIOT nao esta disponivel neste fluxo.');
            }

            $bearerToken = $this->bearerToken($request);
            $produtoCodigo = strtoupper(trim($produtoCodigo));
            $integracaoToken = $this->repository->findByPlainTextToken($bearerToken);

            if ($integracaoToken === null) {
                throw new HttpException(401, 'Token invalido.');
            }

            $this->integrationAuditContext->setIntegracaoTokenUuid($integracaoToken->uuid);
            $this->integrationAuditLogger->setIntegracaoTokenUuid($audit, $integracaoToken->uuid);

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
                    integracaoTokenUuid: $integracaoToken->uuid,
                    contratanteTransportadoraUuid: $integracaoToken->pessoa_uuid_transportadora,
                    contratanteCpfCnpj: preg_replace('/\D/', '', (string) ($integracaoToken->transportadora?->pessoa?->cpf_cnpj ?? '')) ?: null,
                    contratanteRntrc: $contratanteRntrc,
                )
            );

            $response = $next($request);
            $this->integrationAuditLogger->finish($audit, $response, $this->integrationAuditContext);

            return $response;
        } catch (\Throwable $exception) {
            $this->integrationAuditLogger->fail($audit, $exception, $this->integrationAuditContext);

            throw $exception;
        }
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
