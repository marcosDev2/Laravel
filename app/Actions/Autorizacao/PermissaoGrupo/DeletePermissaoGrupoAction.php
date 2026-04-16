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

        $grupoNome = mb_strtoupper((string) $grupo->grupo_nome);

        if ($grupoNome === 'ROOT ADMIN' || (int) $grupo->nivel_acesso >= 4) {
            throw new HttpException(403, 'Grupo root admin nao pode ser excluido.');
        }

        $grupo->delete();
    }
}
