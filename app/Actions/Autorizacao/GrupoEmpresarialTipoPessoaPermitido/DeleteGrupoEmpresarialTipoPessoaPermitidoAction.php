<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;

use App\Repositories\Autorizacao\GrupoEmpresarialTipoPessoaPermitidoRepository;

class DeleteGrupoEmpresarialTipoPessoaPermitidoAction
{
    public function __construct(
        private readonly GrupoEmpresarialTipoPessoaPermitidoRepository $repository,
    ) {
    }

    public function execute(string $id): void
    {
        $tipo = $this->repository->findByIdOrFail($id);

        if (!$tipo->ativo) {
            return;
        }

        $tipo->update(['ativo' => false]);
    }
}
