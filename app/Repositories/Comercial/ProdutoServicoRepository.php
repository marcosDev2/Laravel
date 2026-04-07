<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\TabelaDeApoio\ProdutoServico;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ProdutoServicoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = ProdutoServico::query();
        $this->applyCommonFilters($query, $params);

        return $query->orderBy('nome')->paginate($perPage);
    }

    public function paginateForComercial(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = ProdutoServico::query()
            ->with('categoriaProdutoServico');

        $this->applyCommonFilters($query, $params, true);

        return $query->orderBy('nome')->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): ProdutoServico
    {
        return ProdutoServico::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findByUuidForComercialOrFail(string $uuid): ProdutoServico
    {
        return ProdutoServico::query()
            ->with('categoriaProdutoServico')
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return ProdutoServico::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): ProdutoServico
    {
        return ProdutoServico::query()->create($data);
    }

    public function update(ProdutoServico $produtoServico, array $data): ProdutoServico
    {
        $produtoServico->fill($data);
        $produtoServico->save();

        return $produtoServico->refresh();
    }

    public function delete(ProdutoServico $produtoServico): void
    {
        $produtoServico->delete();
    }

    private function applyCommonFilters(Builder $query, array $params, bool $includeCategoriaFilter = false): void
    {
        if (! empty($params['nome'])) {
            $nome = trim((string) $params['nome']);
            if ($nome !== '') {
                $query->where('nome', 'ilike', '%'.$nome.'%');
            }
        }

        if (! empty($params['codigo'])) {
            $codigo = trim((string) $params['codigo']);
            if ($codigo !== '') {
                $query->where('codigo', 'ilike', '%'.$codigo.'%');
            }
        }

        if (! empty($params['empresa_uuid'])) {
            $empresaUuid = trim((string) $params['empresa_uuid']);
            if ($empresaUuid !== '') {
                $query->where('empresa_uuid', $empresaUuid);
            }
        }

        if ($includeCategoriaFilter && ! empty($params['categoria_produto_servicos_uuid'])) {
            $categoriaProdutoServicoUuid = trim((string) $params['categoria_produto_servicos_uuid']);
            if ($categoriaProdutoServicoUuid !== '') {
                $query->where('categoria_produto_servicos_uuid', $categoriaProdutoServicoUuid);
            }
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('ativo', $ativoFilter);
        }
    }

    private function normalizeBooleanFilter($raw)
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_bool($raw)) {
            return $raw;
        }

        $value = strtolower((string) $raw);
        if (in_array($value, ['1', 'true', 'ativo', 'yes'], true)) {
            return true;
        }

        if (in_array($value, ['0', 'false', 'inativo', 'no'], true)) {
            return false;
        }

        return null;
    }
}
