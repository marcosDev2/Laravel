<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GrupoEmpresarialGrupoRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $nome = $filters['nome'] ?? null;

        return GrupoEmpresarialGrupo::query()
            ->when($nome, fn($query) => $query->where('nome', 'ilike', "%{$nome}%"))
            ->orderBy('nome')
            ->paginate($perPage);
    }

    public function findByIdOrFail(string $id): GrupoEmpresarialGrupo
    {
        return GrupoEmpresarialGrupo::where('uuid', $id)->firstOrFail();
    }


    public function findByIdWithEmpresas(string $id): GrupoEmpresarialGrupo
    {
        return GrupoEmpresarialGrupo::with('empresas')->where('uuid', $id)->firstOrFail();
    }

    public function listOptions(): array
    {
        return GrupoEmpresarialGrupo::query()
            ->orderBy('nome')
            ->get(['uuid', 'nome'])
            ->map(fn(GrupoEmpresarialGrupo $grupo) => [
                'label' => $grupo->nome,
                'value' => $grupo->uuid,
            ])
            ->values()
            ->all();
    }
}
