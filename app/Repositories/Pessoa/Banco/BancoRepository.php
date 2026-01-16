<?php

namespace App\Repositories\Pessoa\Banco;

use App\Models\Pessoa\Banco;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BancoRepository
{
    public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
    {
        return Banco::query()
            ->when($q, fn($query) => $query->where('nome', 'ilike', "%{$q}%")
                ->orWhere('codigo', 'ilike', "%{$q}%"))
            ->orderBy('nome')
            ->paginate($perPage);
    }

    public function findByUuidOrFail(string $uuid): Banco
    {
        return Banco::where('uuid', $uuid)->firstOrFail();
    }

    public function existsByCodigo(string $codigo, ?int $ignoreId = null): bool
    {
        return Banco::query()
            ->where('codigo', $codigo)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function create(array $data): Banco
    {
        return Banco::query()->create($data);
    }

    public function update(Banco $banco, array $data): Banco
    {
        $banco->fill($data);
        $banco->save();
        return $banco->refresh();
    }

    public function delete(Banco $banco): void
    {
        $banco->delete();
    }
}
