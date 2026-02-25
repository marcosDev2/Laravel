<?php

namespace App\Actions\Autorizacao\PermissaoGrupo;

use App\Repositories\Autorizacao\PermissaoGrupoRepository;

class SyncPermissoesAction
{
    public function __construct(
        private readonly PermissaoGrupoRepository $repository,
    ) {
    }

    /**
     * Sincroniza as permissões de um grupo.
     *
     * @param string $id ID do grupo
     * @param array  $permissaoIds Array de UUIDs de permissões
     */
    public function execute(string $id, array $permissaoIds): array
    {
        $grupo = $this->repository->findByIdOrFail($id);
        $grupo->permissoes()->sync($permissaoIds);

        return $grupo->load('permissoes')->toArray();
    }
}
