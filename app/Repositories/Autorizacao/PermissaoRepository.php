<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\Permissao;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PermissaoRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $base = $filters['base'] ?? null;
        $metodo = $filters['metodo'] ?? null;
        $campo = $filters['campo'] ?? null;

        return Permissao::query()
            ->when($base, fn($query) => $query->where('base', 'ilike', "%{$base}%"))
            ->when($metodo, fn($query) => $query->where('metodo', 'ilike', "%{$metodo}%"))
            ->when($campo, fn($query) => $query->where('campo', 'ilike', "%{$campo}%"))
            ->orderBy('base')
            ->orderBy('metodo')
            ->paginate($perPage);
    }

    public function findByIdOrFail(string $id): Permissao
    {
        return Permissao::where('uuid', $id)->firstOrFail();
    }
}
