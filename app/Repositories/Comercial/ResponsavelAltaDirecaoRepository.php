<?php

namespace App\Repositories\Comercial;

use App\Models\Comercial\TabelaDeApoio\ResponsavelAltaDirecao;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ResponsavelAltaDirecaoRepository
{
    public function paginate(array $params, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = $perPage > 0 ? min($perPage, 100) : 15;

        $query = ResponsavelAltaDirecao::query();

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

    public function findByUuidOrFail(string $uuid): ResponsavelAltaDirecao
    {
        return ResponsavelAltaDirecao::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function existsByNome(string $nome, ?string $ignoreUuid = null): bool
    {
        return ResponsavelAltaDirecao::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreUuid, fn ($query) => $query->where('uuid', '!=', $ignoreUuid))
            ->exists();
    }

    public function create(array $data): ResponsavelAltaDirecao
    {
        return ResponsavelAltaDirecao::query()->create($data);
    }

    public function update(ResponsavelAltaDirecao $responsavelAltaDirecao, array $data): ResponsavelAltaDirecao
    {
        $responsavelAltaDirecao->fill($data);
        $responsavelAltaDirecao->save();

        return $responsavelAltaDirecao->refresh();
    }

    public function delete(ResponsavelAltaDirecao $responsavelAltaDirecao): void
    {
        $responsavelAltaDirecao->delete();
    }

    /**
     * @return Collection<int, ResponsavelAltaDirecao>
     */
    public function allActive(): Collection
    {
        return ResponsavelAltaDirecao::query()
            ->where('ativo', true)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('nome')
            ->get();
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
