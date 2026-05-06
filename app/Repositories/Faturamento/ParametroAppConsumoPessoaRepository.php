<?php

namespace App\Repositories\Faturamento;

use App\Enums\TipoParceiroAppConsumo;
use App\Models\Faturamento\ParametroAppConsumoPessoa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ParametroAppConsumoPessoaRepository
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        return ParametroAppConsumoPessoa::query()
            ->with(['pessoa.juridica', 'produtoServico', 'parametroDefault'])
            ->when($filters['pessoa_uuid'] ?? null, fn ($query, $pessoaUuid) => $query->where('pessoa_uuid', $pessoaUuid))
            ->when($filters['tipo_parceiro'] ?? null, fn ($query, $tipoParceiro) => $query->where('tipo_parceiro', $tipoParceiro))
            ->when($filters['produto_servicos_uuid'] ?? null, fn ($query, $produtoUuid) => $query->where('produto_servicos_uuid', $produtoUuid))
            ->when($filters['nome_produto'] ?? null, function ($query, $nomeProduto) {
                $nomeProduto = trim((string) $nomeProduto);

                if ($nomeProduto !== '') {
                    $query->whereHas('produtoServico', fn ($produtoQuery) => $produtoQuery->where('nome', 'ilike', '%'.$nomeProduto.'%'));
                }
            })
            ->when($filters['nome_pessoa'] ?? null, function ($query, $nomePessoa) {
                $nomePessoa = trim((string) $nomePessoa);

                if ($nomePessoa !== '') {
                    $query->whereHas('pessoa', function ($pessoaQuery) use ($nomePessoa) {
                        $pessoaQuery->where('nome', 'ilike', '%'.$nomePessoa.'%')
                            ->orWhereHas('juridica', fn ($juridicaQuery) => $juridicaQuery->where('nome_fantasia', 'ilike', '%'.$nomePessoa.'%'));
                    });
                }
            })
            ->when($filters['documento'] ?? null, function ($query, $documento) {
                $documento = preg_replace('/\D+/', '', (string) $documento) ?: '';

                if ($documento !== '') {
                    $query->whereHas('pessoa', fn ($pessoaQuery) => $pessoaQuery->whereRaw(
                        "regexp_replace(coalesce(cpf_cnpj, ''), '\\D', '', 'g') = ?",
                        [$documento]
                    ));
                }
            })
            ->when($filters['tipo_pagamento_default'] ?? null, fn ($query, $tipoPagamentoDefault) => $query->where('tipo_pagamento_default', $tipoPagamentoDefault))
            ->when(array_key_exists('ativo', $filters), fn ($query) => $query->where('ativo', filter_var($filters['ativo'], FILTER_VALIDATE_BOOL)))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): ParametroAppConsumoPessoa
    {
        return ParametroAppConsumoPessoa::query()
            ->with(['pessoa.juridica', 'produtoServico', 'parametroDefault'])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findActiveByPessoaAndProduto(string $pessoaUuid, string $produtoUuid): ?ParametroAppConsumoPessoa
    {
        return ParametroAppConsumoPessoa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('produto_servicos_uuid', $produtoUuid)
            ->where('ativo', true)
            ->latest('updated_at')
            ->first();
    }

    public function listActiveByPessoa(string $pessoaUuid): Collection
    {
        return ParametroAppConsumoPessoa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('ativo', true)
            ->orderBy('produto_servicos_uuid')
            ->get();
    }

    public function create(array $payload): ParametroAppConsumoPessoa
    {
        return ParametroAppConsumoPessoa::query()->create($payload);
    }

    public function deactivateActiveByPessoaAndProduto(
        string $pessoaUuid,
        string $produtoUuid,
        ?string $ignoreUuid = null,
    ): int {
        return ParametroAppConsumoPessoa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('produto_servicos_uuid', $produtoUuid)
            ->where('ativo', true)
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '<>', $ignoreUuid))
            ->update([
                'ativo' => false,
                'updated_at' => now(),
            ]);
    }

    public function update(ParametroAppConsumoPessoa $model, array $payload): ParametroAppConsumoPessoa
    {
        $model->fill($payload);
        $model->save();

        return $model->refresh();
    }

    public function delete(ParametroAppConsumoPessoa $model): void
    {
        $model->delete();
    }

    public function existsActiveByPessoaAndProduto(string $pessoaUuid, string $produtoUuid): bool
    {
        return ParametroAppConsumoPessoa::query()
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('produto_servicos_uuid', $produtoUuid)
            ->where('ativo', true)
            ->exists();
    }
}
