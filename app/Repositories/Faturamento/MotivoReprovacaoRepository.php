<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\TabelaDeApoio\MotivoReprovacao;
use Illuminate\Pagination\LengthAwarePaginator;

class MotivoReprovacaoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = MotivoReprovacao::query();

        if (!empty($params['descricao'])) {
            $descricao = trim((string) $params['descricao']);
            if ($descricao !== '') {
                $query->where('descricao', 'ilike', '%' . $descricao . '%');
            }
        }

        $ativoFilter = $this->normalizeBooleanFilter($params['ativo'] ?? null);
        if ($ativoFilter === true || $ativoFilter === false) {
            $query->where('ativo', $ativoFilter);
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): MotivoReprovacao
    {
        return MotivoReprovacao::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function create(array $data): MotivoReprovacao
    {
        return MotivoReprovacao::create($data);
    }

    public function update(MotivoReprovacao $motivo, array $data): MotivoReprovacao
    {
        $motivo->update($data);

        return $motivo;
    }

    public function delete(MotivoReprovacao $motivo): void
    {
        $motivo->delete();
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
