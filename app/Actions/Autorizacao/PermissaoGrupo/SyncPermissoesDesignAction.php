<?php

namespace App\Actions\Autorizacao\PermissaoGrupo;

use App\Repositories\Autorizacao\PermissaoGrupoRepository;

class SyncPermissoesDesignAction
{
    public function __construct(
        private readonly PermissaoGrupoRepository $repository,
    ) {
    }

    /**
     * Sincroniza as permissões de design de um grupo.
     *
     * @param string $id            UUID do grupo
     * @param array  $designIds     Array de UUIDs de permissões de design
     */
    public function execute(string $id, array $designIds): array
    {
        $grupo = $this->repository->findByIdOrFail($id);
        $grupo->permissoesDesign()->sync($designIds);

        return $grupo->load('permissoesDesign')->toArray();
    }
}
