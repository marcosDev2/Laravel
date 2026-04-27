<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\ParametroFatura;
use Illuminate\Support\Collection;

class ParametroFaturaRepository
{
    private const GENERATION_RELATIONS = [
        'pessoa.juridica',
        'pessoa.pessoaEmpresa',
        'produtoServico',
        'tipoFaturamento.dias.planoPagamento',
        'tipoFaturamento.dias.execucaoDias',
        'tipoFaturamento.origemDocumentos',
    ];

    public function findActiveByPessoaAndProduto(string $pessoaUuid, string $produtoServicoUuid): Collection
    {
        return ParametroFatura::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('produto_servicos_uuid', $produtoServicoUuid)
            ->where('ativo', true)
            ->get();
    }

    public function listActiveForGeneration(array $filters = []): Collection
    {
        return ParametroFatura::query()
            ->with(self::GENERATION_RELATIONS)
            ->where('ativo', true)
            ->when(
                !empty($filters['pessoa_uuid']),
                fn ($query) => $query->where('pessoa_uuid', $filters['pessoa_uuid'])
            )
            ->when(
                !empty($filters['produto_servicos_uuid']),
                fn ($query) => $query->where('produto_servicos_uuid', $filters['produto_servicos_uuid'])
            )
            ->orderBy('pessoa_uuid')
            ->orderBy('produto_servicos_uuid')
            ->get();
    }

    public function deactivateActiveByPessoaAndProduto(string $pessoaUuid, string $produtoServicoUuid): int
    {
        return ParametroFatura::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('produto_servicos_uuid', $produtoServicoUuid)
            ->where('ativo', true)
            ->update(['ativo' => false]);
    }

    public function create(array $data): ParametroFatura
    {
        return ParametroFatura::query()->create($data);
    }

    public function replaceActiveForPessoaProduto(array $data): ParametroFatura
    {
        $this->deactivateActiveByPessoaAndProduto($data['pessoa_uuid'], $data['produto_servicos_uuid']);

        return $this->create([
            'pessoa_uuid' => $data['pessoa_uuid'],
            'produto_servicos_uuid' => $data['produto_servicos_uuid'],
            'tipo_faturamento_uuid' => $data['tipo_faturamento_uuid'],
            'taxa' => $data['taxa'],
            'taxa_pagamento_agencia' => $data['taxa_pagamento_agencia'] ?? null,
            'ativo' => true,
        ]);
    }
}
