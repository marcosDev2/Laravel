<?php

namespace App\Actions\Autorizacao\PermissaoGrupo;

use App\Repositories\Autorizacao\PermissaoGrupoRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DeletePermissaoGrupoAction
{
    public function __construct(
        private readonly PermissaoGrupoRepository $repository,
    ) {
    }

    public function execute(string $id): void
    {
        $grupo = $this->repository->findByIdOrFail($id);

        if (mb_strtoupper((string) $grupo->grupo_nome) === 'ADMIN' || (int) $grupo->nivel_acesso >= 5) {
            throw new HttpException(403, 'Grupo superadmin nao pode ser excluido.');
        }

        $grupo->delete();
    }
}
