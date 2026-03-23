<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\ParametroFatura;
use Illuminate\Support\Collection;

class ParametroFaturaRepository
{
    public function findActiveByPessoaAndProduto(string $pessoaUuid, string $produtoServicoUuid): Collection
    {
        return ParametroFatura::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('produto_servicos_uuid', $produtoServicoUuid)
            ->where('ativo', true)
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
            'plano_pagamento_uuid' => $data['plano_pagamento_uuid'],
            'produto_servicos_uuid' => $data['produto_servicos_uuid'],
            'tipo_faturamento_uuid' => $data['tipo_faturamento_uuid'],
            'taxa' => $data['taxa'],
            'ativo' => true,
        ]);
    }
}
