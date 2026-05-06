<?php

namespace App\Repositories\Faturamento;

use App\Enums\TipoParceiroAppConsumo;
use App\Models\Faturamento\ParametroAppConsumoDefault;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ParametroAppConsumoDefaultRepository
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        return ParametroAppConsumoDefault::query()
            ->with(['produtoServico'])
            ->when($filters['tipo_parceiro'] ?? null, fn ($query, $tipoParceiro) => $query->where('tipo_parceiro', $tipoParceiro))
            ->when($filters['produto_servicos_uuid'] ?? null, fn ($query, $produtoUuid) => $query->where('produto_servicos_uuid', $produtoUuid))
            ->when($filters['nome_produto'] ?? null, function ($query, $nomeProduto) {
                $nomeProduto = trim((string) $nomeProduto);

                if ($nomeProduto !== '') {
                    $query->whereHas('produtoServico', fn ($produtoQuery) => $produtoQuery->where('nome', 'ilike', '%'.$nomeProduto.'%'));
                }
            })
            ->when($filters['codigo_produto'] ?? null, function ($query, $codigoProduto) {
                $codigoProduto = trim((string) $codigoProduto);

                if ($codigoProduto !== '') {
                    $query->whereHas('produtoServico', fn ($produtoQuery) => $produtoQuery->where('codigo', 'ilike', '%'.$codigoProduto.'%'));
                }
            })
            ->when($filters['tipo_pagamento_default'] ?? null, fn ($query, $tipoPagamentoDefault) => $query->where('tipo_pagamento_default', $tipoPagamentoDefault))
            ->when(array_key_exists('ativo', $filters), fn ($query) => $query->where('ativo', filter_var($filters['ativo'], FILTER_VALIDATE_BOOL)))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): ParametroAppConsumoDefault
    {
        return ParametroAppConsumoDefault::query()
            ->with(['produtoServico'])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findActiveByTipoParceiroAndProduto(TipoParceiroAppConsumo $tipoParceiro, string $produtoUuid): ?ParametroAppConsumoDefault
    {
        return ParametroAppConsumoDefault::query()
            ->where('tipo_parceiro', $tipoParceiro->value)
            ->where('produto_servicos_uuid', $produtoUuid)
            ->where('ativo', true)
            ->latest('updated_at')
            ->first();
    }

    public function listActiveByTipoParceiro(TipoParceiroAppConsumo $tipoParceiro): Collection
    {
        return ParametroAppConsumoDefault::query()
            ->where('tipo_parceiro', $tipoParceiro->value)
            ->where('ativo', true)
            ->orderBy('produto_servicos_uuid')
            ->get();
    }

    public function create(array $payload): ParametroAppConsumoDefault
    {
        return ParametroAppConsumoDefault::query()->create($payload);
    }

    public function deactivateActiveByTipoParceiroAndProduto(
        string $tipoParceiro,
        string $produtoUuid,
        ?string $ignoreUuid = null,
    ): int {
        return ParametroAppConsumoDefault::query()
            ->where('tipo_parceiro', $tipoParceiro)
            ->where('produto_servicos_uuid', $produtoUuid)
            ->where('ativo', true)
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '<>', $ignoreUuid))
            ->update([
                'ativo' => false,
                'updated_at' => now(),
            ]);
    }

    public function update(ParametroAppConsumoDefault $model, array $payload): ParametroAppConsumoDefault
    {
        $model->fill($payload);
        $model->save();

        return $model->refresh();
    }

    public function delete(ParametroAppConsumoDefault $model): void
    {
        $model->delete();
    }
}
