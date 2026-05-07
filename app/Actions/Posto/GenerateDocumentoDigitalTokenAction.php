<?php

namespace App\Actions\Posto;

use App\Repositories\Posto\DocumentoDigitalConsumoTokenRepository;
use App\Repositories\Posto\DocumentoDigitalRepository;
use App\Services\WhatsApp\DocumentoDigitalTokenNotificationService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class GenerateDocumentoDigitalTokenAction
{
    public function __construct(
        private readonly DocumentoDigitalRepository $documentoDigitalRepository,
        private readonly DocumentoDigitalConsumoTokenRepository $tokenRepository,
        private readonly DocumentoDigitalTokenNotificationService $notificationService,
    ) {
    }

    public function execute(string $lancamentoUuid, string $postoPessoaUuid, ?string $usuarioUuid): array
    {
        $documento = $this->documentoDigitalRepository->findCiotForConsumptionOrFail($lancamentoUuid);
        $this->ensureCiot($documento);

        $latest = $this->tokenRepository->latestForLancamento((string) $documento->lancamento_uuid, $postoPessoaUuid);
        $lockSeconds = max(1, (int) config('lancamento.documentos_digitais.consumo_token.resend_lock_seconds', 60));

        if ($latest !== null && $latest->created_at !== null && $latest->created_at->gt(now()->subSeconds($lockSeconds))) {
            throw new HttpException(422, 'Aguarde antes de solicitar um novo token de consumo.');
        }

        $tokenLength = max(4, (int) config('lancamento.documentos_digitais.consumo_token.length', 6));
        $token = str_pad((string) random_int(0, (10 ** $tokenLength) - 1), $tokenLength, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(max(1, (int) config('lancamento.documentos_digitais.consumo_token.ttl_minutes', 10)));
        $maxAttempts = max(1, (int) config('lancamento.documentos_digitais.consumo_token.max_attempts', 5));

        $tokenRecord = DB::transaction(function () use ($documento, $postoPessoaUuid, $usuarioUuid, $token, $expiresAt, $maxAttempts) {
            $this->tokenRepository->invalidateActiveForLancamento((string) $documento->lancamento_uuid, $postoPessoaUuid);

            return $this->tokenRepository->create([
                'lancamento_uuid' => (string) $documento->lancamento_uuid,
                'posto_pessoa_uuid' => $postoPessoaUuid,
                'usuario_uuid' => $usuarioUuid,
                'produto_codigo' => (string) $documento->produto_codigo,
                'telefone' => (string) $documento->telefone_beneficiado,
                'token_hash' => hash('sha256', $token),
                'attempts' => 0,
                'max_attempts' => $maxAttempts,
                'expires_at' => $expiresAt,
            ]);
        });

        try {
            $this->notificationService->sendCiotConsumptionToken((string) $documento->telefone_beneficiado, $token);
        } catch (Throwable $throwable) {
            $this->tokenRepository->invalidateActiveForLancamento((string) $documento->lancamento_uuid, $postoPessoaUuid);

            throw new HttpException(503, 'Nao foi possivel enviar o token de consumo por WhatsApp.', $throwable);
        }

        $payload = [
            'token_id' => $tokenRecord->uuid,
            'expires_at' => $expiresAt->toDateTimeString(),
            'message' => 'Token enviado com sucesso.',
        ];

        if ((bool) config('lancamento.documentos_digitais.consumo_token.return_token_in_response', false)) {
            $payload['token'] = $token;
        }

        return [
            'data' => $payload,
        ];
    }

    private function ensureCiot(object $documento): void
    {
        if (strtoupper((string) $documento->produto_codigo) !== 'CIOT') {
            throw new HttpException(422, 'Geracao de token disponivel apenas para documentos CIOT.');
        }

        if (! filled($documento->telefone_beneficiado)) {
            throw new HttpException(422, 'Telefone do beneficiario nao disponivel para envio do token.');
        }
    }
}
