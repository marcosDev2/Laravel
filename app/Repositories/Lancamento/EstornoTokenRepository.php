<?php

namespace App\Repositories\Lancamento;

use App\Models\Lancamento\EstornoToken;

class EstornoTokenRepository
{
    public function latestForOperacao(string $operacaoUuid, string $postoPessoaUuid, string $produtoCodigo): ?EstornoToken
    {
        return EstornoToken::query()
            ->where('operacao_uuid', $operacaoUuid)
            ->where('posto_pessoa_uuid', $postoPessoaUuid)
            ->where('produto_codigo', strtoupper($produtoCodigo))
            ->latest('created_at')
            ->first();
    }

    public function latestActiveForOperacao(string $operacaoUuid, string $postoPessoaUuid, string $produtoCodigo): ?EstornoToken
    {
        return EstornoToken::query()
            ->where('operacao_uuid', $operacaoUuid)
            ->where('posto_pessoa_uuid', $postoPessoaUuid)
            ->where('produto_codigo', strtoupper($produtoCodigo))
            ->whereNull('invalidated_at')
            ->whereNull('consumed_at')
            ->latest('created_at')
            ->first();
    }

    public function invalidateActiveForOperacao(string $operacaoUuid, string $postoPessoaUuid, string $produtoCodigo): int
    {
        return EstornoToken::query()
            ->where('operacao_uuid', $operacaoUuid)
            ->where('posto_pessoa_uuid', $postoPessoaUuid)
            ->where('produto_codigo', strtoupper($produtoCodigo))
            ->whereNull('invalidated_at')
            ->whereNull('consumed_at')
            ->update([
                'invalidated_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function create(array $payload): EstornoToken
    {
        return EstornoToken::create($payload);
    }

    public function incrementAttempts(EstornoToken $token, bool $invalidate = false): EstornoToken
    {
        $token->forceFill([
            'attempts' => $token->attempts + 1,
            'invalidated_at' => $invalidate ? now() : $token->invalidated_at,
        ])->save();

        return $token->refresh();
    }

    public function markConsumed(EstornoToken $token, ?string $usuarioUuid): EstornoToken
    {
        $token->forceFill([
            'consumed_at' => now(),
            'consumed_by_uuid' => $usuarioUuid,
        ])->save();

        return $token->refresh();
    }
}
