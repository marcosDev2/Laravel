<?php

namespace App\Repositories\Crm\Cidade;

use App\Models\Crm\Cidade;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CidadeRepository
{
    public function paginate(?string $q, ?string $estadoUuid = null, int $perPage = 15): LengthAwarePaginator
    {
        return Cidade::query()
            ->with('estado')
            ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%"))
            ->when($estadoUuid, fn($query) => $query->whereHas('estado', fn($q) => $q->where('uuid', $estadoUuid)))
            ->orderBy('nome')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): Cidade
    {
        return Cidade::with('estado')->where('uuid', $uuid)->firstOrFail();
    }

    public function getByEstado(string $estadoUuid): Collection
    {
        return Cidade::query()
            ->whereHas('estado', fn($q) => $q->where('uuid', $estadoUuid))
            ->where('ativo', true)
            ->orderBy('nome')
            ->get();
    }

    public function ativos(): Collection
    {
        return Cidade::query()
            ->with('estado')
            ->where('ativo', true)
            ->orderBy('nome')
            ->get();
    }
}
