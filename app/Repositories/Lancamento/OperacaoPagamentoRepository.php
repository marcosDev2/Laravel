<?php

namespace App\Repositories\Lancamento;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OperacaoPagamentoRepository
{
    public function upsertByOperacaoUuid(string $operacaoUuid, array $payload): void
    {
        $existing = DB::table('lancamento.operacao_pagamento')
            ->where('operacao_uuid', $operacaoUuid)
            ->select(['uuid', 'created_at'])
            ->first();

        DB::table('lancamento.operacao_pagamento')->updateOrInsert(
            ['operacao_uuid' => $operacaoUuid],
            [
                'uuid' => is_string($existing?->uuid ?? null) && $existing->uuid !== '' ? $existing->uuid : (string) Str::uuid(),
                'tipo_pagamento' => $payload['tipo_pagamento'],
                'pessoa_pix_uuid' => $payload['pessoa_pix_uuid'] ?? null,
                'dado_bancario_uuid' => $payload['dado_bancario_uuid'] ?? null,
                'pix_tipo_chave' => $payload['pix_tipo_chave'] ?? null,
                'pix_chave' => $payload['pix_chave'] ?? null,
                'banco_uuid' => $payload['banco_uuid'] ?? null,
                'agencia' => $payload['agencia'] ?? null,
                'conta' => $payload['conta'] ?? null,
                'tipo_conta' => $payload['tipo_conta'] ?? null,
                'favorecido_nome' => $payload['favorecido_nome'] ?? null,
                'favorecido_documento' => $payload['favorecido_documento'] ?? null,
                'updated_at' => now(),
                'created_at' => $existing?->created_at ?? now(),
            ]
        );
    }
}
