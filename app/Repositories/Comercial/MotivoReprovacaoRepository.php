<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\TabelaDeApoio\MotivoReprovacao;
use Illuminate\Pagination\LengthAwarePaginator;

class MotivoReprovacaoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = MotivoReprovacao::query();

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

    public function findByUuidOrFail(string $uuid): MotivoReprovacao
    {
        return MotivoReprovacao::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return MotivoReprovacao::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): MotivoReprovacao
    {
        return MotivoReprovacao::query()->create($data);
    }

    public function update(MotivoReprovacao $motivoReprovacao, array $data): MotivoReprovacao
    {
        $motivoReprovacao->fill($data);
        $motivoReprovacao->save();

        return $motivoReprovacao->refresh();
    }

    public function delete(MotivoReprovacao $motivoReprovacao): void
    {
        $motivoReprovacao->delete();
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
