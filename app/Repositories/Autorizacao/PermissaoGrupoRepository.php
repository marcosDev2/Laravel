<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PermissaoGrupoRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $grupoNome = $filters['grupo_nome'] ?? null;

        return PermissaoGrupo::query()
            ->when($grupoNome, fn($query) => $query->where('grupo_nome', 'ilike', "%{$grupoNome}%"))
            ->orderBy('grupo_nome')
            ->paginate($perPage);
    }

    public function findByIdOrFail(string $id): PermissaoGrupo
    {
        return PermissaoGrupo::where('uuid', $id)->firstOrFail();
    }


    public function findByIdWithPermissoes(string $id): PermissaoGrupo
    {
        return PermissaoGrupo::with(['permissoes', 'permissoesDesign'])
            ->where('uuid', $id)
            ->firstOrFail();
    }

    public function listOptions(): array
    {
        return PermissaoGrupo::query()
            ->orderBy('grupo_nome')
            ->get(['uuid', 'grupo_nome'])
            ->map(fn(PermissaoGrupo $grupo) => [
                'label' => $grupo->grupo_nome,
                'value' => $grupo->uuid,
            ])
            ->values()
            ->all();
    }
}
