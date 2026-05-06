<?php

namespace App\Actions\Posto;

use App\Models\Lancamento\DocumentoDigitalConsumoToken;
use App\Repositories\Posto\DocumentoDigitalConsumoTokenRepository;
use App\Repositories\Posto\DocumentoDigitalRepository;

class ValidateDocumentoDigitalTokenAction
{
    public function __construct(
        private readonly DocumentoDigitalRepository $documentoDigitalRepository,
        private readonly DocumentoDigitalConsumoTokenRepository $tokenRepository,
    ) {
    }

    public function execute(array $data, string $postoPessoaUuid): array
    {
        $documento = $this->documentoDigitalRepository->findOrFail($data['documento_uuid'], $postoPessoaUuid);
        $token = $this->tokenRepository->latestActiveForLancamento((string) $documento->lancamento_uuid, $postoPessoaUuid);

        if (! $this->isValidToken($token, $data['token'])) {
            return [
                'valid' => false,
                'message' => 'Token invalido ou expirado.',
            ];
        }

        $this->tokenRepository->markValidated($token);

        return [
            'valid' => true,
            'message' => 'Token validado com sucesso.',
        ];
    }

    public function ensureValidForConsumption(string $lancamentoUuid, string $postoPessoaUuid, string $token): DocumentoDigitalConsumoToken
    {
        $tokenRecord = $this->tokenRepository->latestActiveForLancamento($lancamentoUuid, $postoPessoaUuid);

        if (! $this->isValidToken($tokenRecord, $token)) {
            abort(422, 'Token invalido ou expirado.');
        }

        return $tokenRecord;
    }

    private function isValidToken(?DocumentoDigitalConsumoToken $tokenRecord, string $token): bool
    {
        if ($tokenRecord === null) {
            return false;
        }

        if ($tokenRecord->expires_at === null || $tokenRecord->expires_at->isPast()) {
            return false;
        }

        if ($tokenRecord->invalidated_at !== null || $tokenRecord->consumed_at !== null) {
            return false;
        }

        $hash = hash('sha256', $token);

        if (hash_equals((string) $tokenRecord->token_hash, $hash)) {
            return true;
        }

        $invalidate = ((int) $tokenRecord->attempts + 1) >= (int) $tokenRecord->max_attempts;
        $this->tokenRepository->incrementAttempts($tokenRecord, $invalidate);

        return false;
    }
}
