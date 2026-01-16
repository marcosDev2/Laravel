<?php

namespace App\Repositories\Pessoa\Regiao;

use App\Models\Pessoa\Regiao;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RegiaoRepository
{
    public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
    {
        return Regiao::query()
            ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
            ->orderBy('nome')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): Regiao
    {
        return Regiao::where('uuid', $uuid)->firstOrFail();
    }

    public function existsByNome(string $nome, ?int $ignoreId = null): bool
    {
        return Regiao::query()
            ->whereRaw('lower(nome) = lower(?)', [$nome])
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function create(array $data): Regiao
    {
        return Regiao::query()->create($data);
    }

    public function update(Regiao $regiao, array $data): Regiao
    {
        $regiao->fill($data);
        $regiao->save();
        return $regiao->refresh();
    }

    public function delete(Regiao $regiao): void
    {
        $regiao->delete();
    }
}
