<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\TabelaDeApoio\CategoriaProdutoServico;
use Illuminate\Pagination\LengthAwarePaginator;

class CategoriaProdutoServicoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = CategoriaProdutoServico::query();

        if (! empty($params['nome'])) {
            $nome = trim((string) $params['nome']);
            if ($nome !== '') {
                $query->where('nome', 'ilike', '%'.$nome.'%');
            }
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('ativo', $ativoFilter);
        }

        return $query->orderBy('nome')->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): CategoriaProdutoServico
    {
        return CategoriaProdutoServico::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function findActiveByUuid(string $uuid): ?CategoriaProdutoServico
    {
        return CategoriaProdutoServico::query()
            ->where('uuid', $uuid)
            ->where('ativo', true)
            ->first();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return CategoriaProdutoServico::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): CategoriaProdutoServico
    {
        return CategoriaProdutoServico::query()->create($data);
    }

    public function update(CategoriaProdutoServico $categoriaProdutoServico, array $data): CategoriaProdutoServico
    {
        $categoriaProdutoServico->fill($data);
        $categoriaProdutoServico->save();

        return $categoriaProdutoServico->refresh();
    }

    public function delete(CategoriaProdutoServico $categoriaProdutoServico): void
    {
        $categoriaProdutoServico->delete();
    }

    private function normalizeBooleanFilter($raw): ?bool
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
