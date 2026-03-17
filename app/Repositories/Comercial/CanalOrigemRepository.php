<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\TabelaDeApoio\CanalOrigem;
use Illuminate\Pagination\LengthAwarePaginator;

class CanalOrigemRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = CanalOrigem::query();

        if (!empty($params['nome'])) {
            $nome = trim((string) $params['nome']);
            if ($nome !== '') {
                $query->where('nome', 'ilike', '%' . $nome . '%');
            }
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('ativo', $ativoFilter);
        }

        return $query->orderBy('nome')->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): CanalOrigem
    {
        return CanalOrigem::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return CanalOrigem::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): CanalOrigem
    {
        return CanalOrigem::query()->create($data);
    }

    public function update(CanalOrigem $canalOrigem, array $data): CanalOrigem
    {
        $canalOrigem->fill($data);
        $canalOrigem->save();

        return $canalOrigem->refresh();
    }

    public function delete(CanalOrigem $canalOrigem): void
    {
        $canalOrigem->delete();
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
