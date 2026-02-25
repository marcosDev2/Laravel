<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialGrupo;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Repositories\Autorizacao\GrupoEmpresarialGrupoRepository;

class UpdateGrupoEmpresarialGrupoAction
{
    public function __construct(
        private readonly GrupoEmpresarialGrupoRepository $repository,
    ) {
    }

    public function execute(string $id, array $data): GrupoEmpresarialGrupo
    {
        $grupo = $this->repository->findByIdOrFail($id);

        $fields = [];

        if (array_key_exists('nome', $data)) {
            $fields['nome'] = $data['nome'];
        }

        if (!empty($fields)) {
            $grupo->update($fields);
        }

        return $grupo->fresh();
    }
}
