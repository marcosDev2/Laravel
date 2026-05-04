<?php

namespace App\Actions\Lancamento\Integracoes\Tokens;

use App\Models\Lancamento\IntegracaoToken;

trait FormatsIntegracaoToken
{
    private function formatToken(IntegracaoToken $token): array
    {
        return [
            'uuid' => $token->uuid,
            'pessoa_uuid_transportadora' => $token->pessoa_uuid_transportadora,
            'transportadora' => $token->transportadora?->pessoa ? [
                'cpf_cnpj' => $token->transportadora->pessoa->cpf_cnpj,
                'nome' => $token->transportadora->pessoa->nome,
                'rntrc' => $token->transportadora->rntrc,
            ] : null,
            'tms_uuid' => $token->tms_uuid,
            'tms_nome' => $token->tms?->nome,
            'token_prefix' => $token->token_prefix,
            'ativo' => (bool) $token->ativo,
            'created_by' => $token->created_by,
            'invalidated_by' => $token->invalidated_by,
            'invalidated_at' => $token->invalidated_at?->toISOString(),
            'last_used_at' => $token->last_used_at?->toISOString(),
            'produtos' => $token->produtos
                ->map(static fn ($produto): array => [
                    'uuid' => $produto->uuid,
                    'codigo' => $produto->codigo,
                    'nome' => $produto->nome,
                ])
                ->values()
                ->all(),
            'created_at' => $token->created_at?->toISOString(),
            'updated_at' => $token->updated_at?->toISOString(),
        ];
    }
}
