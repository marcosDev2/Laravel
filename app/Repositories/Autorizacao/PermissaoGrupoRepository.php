<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PermissaoGrupoRepository
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $grupoNome = $filters['grupo_nome'] ?? null;

        $paginator = PermissaoGrupo::query()
            ->with([
                'permissoes' => fn($query) => $query->select([
                    'autorizacao.permissao.uuid',
                    'autorizacao.permissao.base',
                ]),
            ])
            ->when($grupoNome, fn($query) => $query->where('grupo_nome', 'ilike', "%{$grupoNome}%"))
            ->orderBy('grupo_nome')
            ->paginate($perPage);

        $paginator->getCollection()->transform(function (PermissaoGrupo $grupo) {
            $rotasPais = $grupo->permissoes
                ->pluck('base')
                ->filter()
                ->map(function ($base) {
                    $segmentos = explode('/', (string) $base);
                    return $segmentos[0] ?? null;
                })
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            $grupo->setAttribute('rotas_pais', $rotasPais);
            $grupo->unsetRelation('permissoes');

            return $grupo;
        });

        return $paginator;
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
