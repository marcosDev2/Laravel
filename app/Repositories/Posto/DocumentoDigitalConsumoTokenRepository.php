<?php

namespace App\Repositories\Posto;

use App\Models\Lancamento\DocumentoDigitalConsumoToken;

class DocumentoDigitalConsumoTokenRepository
{
    public function latestForLancamento(string $lancamentoUuid, string $postoPessoaUuid): ?DocumentoDigitalConsumoToken
    {
        return DocumentoDigitalConsumoToken::query()
            ->where('lancamento_uuid', $lancamentoUuid)
            ->where('posto_pessoa_uuid', $postoPessoaUuid)
            ->latest('created_at')
            ->first();
    }

    public function latestActiveForLancamento(string $lancamentoUuid, string $postoPessoaUuid): ?DocumentoDigitalConsumoToken
    {
        return DocumentoDigitalConsumoToken::query()
            ->where('lancamento_uuid', $lancamentoUuid)
            ->where('posto_pessoa_uuid', $postoPessoaUuid)
            ->whereNull('invalidated_at')
            ->whereNull('consumed_at')
            ->latest('created_at')
            ->first();
    }

    public function invalidateActiveForLancamento(string $lancamentoUuid, string $postoPessoaUuid): int
    {
        return DocumentoDigitalConsumoToken::query()
            ->where('lancamento_uuid', $lancamentoUuid)
            ->where('posto_pessoa_uuid', $postoPessoaUuid)
            ->whereNull('invalidated_at')
            ->whereNull('consumed_at')
            ->update([
                'invalidated_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function create(array $payload): DocumentoDigitalConsumoToken
    {
        return DocumentoDigitalConsumoToken::create($payload);
    }

    public function markValidated(DocumentoDigitalConsumoToken $token): DocumentoDigitalConsumoToken
    {
        $token->forceFill([
            'validated_at' => now(),
        ])->save();

        return $token->refresh();
    }

    public function incrementAttempts(DocumentoDigitalConsumoToken $token, bool $invalidate = false): DocumentoDigitalConsumoToken
    {
        $token->forceFill([
            'attempts' => $token->attempts + 1,
            'invalidated_at' => $invalidate ? now() : $token->invalidated_at,
        ])->save();

        return $token->refresh();
    }

    public function markConsumed(DocumentoDigitalConsumoToken $token, ?string $usuarioUuid): DocumentoDigitalConsumoToken
    {
        $token->forceFill([
            'consumed_at' => now(),
            'consumed_by_uuid' => $usuarioUuid,
        ])->save();

        return $token->refresh();
    }
}
