<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\TabelaDeApoio\ConsultorVenda;
use Illuminate\Pagination\LengthAwarePaginator;

class ConsultorVendaRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = ConsultorVenda::query();

        if (!empty($params['nome'])) {
            $nome = trim((string) $params['nome']);
            if ($nome !== '') {
                $query->where('nome', 'ilike', '%' . $nome . '%');
            }
        }

        if (!empty($params['email'])) {
            $email = trim((string) $params['email']);
            if ($email !== '') {
                $query->where('email', 'ilike', '%' . $email . '%');
            }
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('ativo', $ativoFilter);
        }

        return $query->orderBy('nome')->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): ConsultorVenda
    {
        return ConsultorVenda::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return ConsultorVenda::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): ConsultorVenda
    {
        return ConsultorVenda::query()->create($data);
    }

    public function update(ConsultorVenda $consultorVenda, array $data): ConsultorVenda
    {
        $consultorVenda->fill($data);
        $consultorVenda->save();

        return $consultorVenda->refresh();
    }

    public function delete(ConsultorVenda $consultorVenda): void
    {
        $consultorVenda->delete();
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
