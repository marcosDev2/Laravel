<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\TabelaDeApoio\PlanoPagamento;
use Illuminate\Pagination\LengthAwarePaginator;

class PlanoPagamentoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = PlanoPagamento::query();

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

    public function findByUuidOrFail(string $uuid): PlanoPagamento
    {
        return PlanoPagamento::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return PlanoPagamento::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): PlanoPagamento
    {
        return PlanoPagamento::query()->create($data);
    }

    public function update(PlanoPagamento $planoPagamento, array $data): PlanoPagamento
    {
        $planoPagamento->fill($data);
        $planoPagamento->save();

        return $planoPagamento->refresh();
    }

    public function delete(PlanoPagamento $planoPagamento): void
    {
        $planoPagamento->delete();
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
