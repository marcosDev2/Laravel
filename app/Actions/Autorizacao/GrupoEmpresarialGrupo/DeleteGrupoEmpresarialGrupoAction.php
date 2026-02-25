<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialGrupo;

use App\Repositories\Autorizacao\GrupoEmpresarialGrupoRepository;

class DeleteGrupoEmpresarialGrupoAction
{
    public function __construct(
        private readonly GrupoEmpresarialGrupoRepository $repository,
    ) {
    }

    public function execute(string $id): void
    {
        $grupo = $this->repository->findByIdOrFail($id);
        $grupo->delete();
    }
}
