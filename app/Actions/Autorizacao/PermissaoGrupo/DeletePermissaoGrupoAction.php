<?php

namespace App\Actions\Autorizacao\PermissaoGrupo;

use App\Repositories\Autorizacao\PermissaoGrupoRepository;

class DeletePermissaoGrupoAction
{
    public function __construct(
        private readonly PermissaoGrupoRepository $repository,
    ) {
    }

    public function execute(string $id): void
    {
        $grupo = $this->repository->findByIdOrFail($id);
        $grupo->delete();
    }
}
