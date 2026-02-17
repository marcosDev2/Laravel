<?php

namespace App\Repositories\Controladoria;

use App\Models\Controladoria\TabelaDeApoio\FinanceiroCategoria;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FinanceiroCategoriaRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $query = FinanceiroCategoria::query()->with('historico');

        $tiposFilter = $this->normalizeTipoFilter($params['tipo'] ?? null);
        if (!empty($tiposFilter)) {
            $query->whereIn('tipo', $tiposFilter);
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('ativo', $ativoFilter);
        } elseif ($ativoFilter !== 'all') {
            $query->where('ativo', true);
        }

        if (!empty($params['descricao'])) {
            $descricao = trim((string) $params['descricao']);
            if ($descricao !== '') {
                $query->where('descricao', 'ilike', '%' . $descricao . '%');
            }
        }

        return $query->paginate($perPage);
    }

    public function findByUuidWithHistorico(string $uuid): FinanceiroCategoria
    {
        return FinanceiroCategoria::query()
            ->with('historico')
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function findByUuidOrFail(string $uuid): FinanceiroCategoria
    {
        return FinanceiroCategoria::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): FinanceiroCategoria
    {
        return FinanceiroCategoria::create($data);
    }

    public function update(FinanceiroCategoria $categoria, array $data): FinanceiroCategoria
    {
        $categoria->fill($data);
        $categoria->save();

        return $categoria;
    }

    public function deleteByUuid(string $uuid): void
    {
        $categoria = $this->findByUuidOrFail($uuid);
        $categoria->delete();
    }

    public function existsByHistoricoUuid(string $historicoUuid, ?string $ignoreUuid = null): bool
    {
        return FinanceiroCategoria::query()
            ->where('historico_uuid', $historicoUuid)
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    private function normalizeTipoFilter($raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        $values = is_array($raw)
            ? $raw
            : (str_contains((string) $raw, ',')
                ? array_map('trim', explode(',', (string) $raw))
                : [trim((string) $raw)]);

        $tipos = [];
        foreach ($values as $value) {
            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value === null || $value === '') {
                continue;
            }

            if (is_numeric($value)) {
                $tipos[] = (int) $value;
            }
        }

        return array_values(array_unique($tipos));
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
        if (in_array($value, ['all', 'todos', '*'], true)) {
            return 'all';
        }

        if (in_array($value, ['1', 'true', 'ativo', 'yes'], true)) {
            return true;
        }

        if (in_array($value, ['0', 'false', 'inativo', 'no'], true)) {
            return false;
        }

        return null;
    }
}
