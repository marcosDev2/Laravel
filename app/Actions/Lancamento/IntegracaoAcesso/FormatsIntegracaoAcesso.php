<?php

namespace App\Actions\Lancamento\IntegracaoAcesso;

use App\Models\Lancamento\IntegracaoAcesso;

trait FormatsIntegracaoAcesso
{
    private function formatAcesso(IntegracaoAcesso $acesso): array
    {
        return [
            'uuid' => $acesso->uuid,
            'pessoa_uuid' => $acesso->pessoa_uuid,
            'transportadora_uuid' => $acesso->pessoa_uuid,
            'transportadora_nome' => $acesso->transportadora?->pessoa?->nome,
            'produto_uuid' => $acesso->produto_uuid,
            'produto_codigo' => $acesso->produto?->codigo,
            'produto_nome' => $acesso->produto?->nome,
            'ativo' => (bool) $acesso->ativo,
            'parametros' => $acesso->parametros ?? [],
            'emitentes' => $acesso->emitentes
                ->map(fn ($emitente) => [
                    'pessoa_uuid' => $emitente->pessoa_uuid,
                    'nome' => $emitente->empresa?->pessoa?->nome,
                    'cpf_cnpj' => $emitente->empresa?->pessoa?->cpf_cnpj,
                ])
                ->values()
                ->all(),
        ];
    }
}
