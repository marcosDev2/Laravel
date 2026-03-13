<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialGrupo;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Repositories\Autorizacao\GrupoEmpresarialGrupoRepository;

class UpdateGrupoEmpresarialGrupoAction
{
    public function __construct(
        private readonly GrupoEmpresarialGrupoRepository $repository,
        private readonly SyncEmpresasAction $syncEmpresasAction,
    ) {
    }

    public function execute(string $id, array $data): GrupoEmpresarialGrupo
    {
        $grupo = $this->repository->findByIdOrFail($id);

        $fields = [];

        if (array_key_exists('nome', $data)) {
            $fields['nome'] = $data['nome'];
        }

        if (array_key_exists('tipo_pessoa_permitido_uuid', $data)) {
            $fields['tipo_pessoa_permitido_uuid'] = $data['tipo_pessoa_permitido_uuid'];
        }

        if (!empty($fields)) {
            $grupo->update($fields);
        }

        if (array_key_exists('pessoa_uuids', $data)) {
            $this->syncEmpresasAction->execute($grupo->uuid, $data['pessoa_uuids']);
        }

        return $grupo->fresh();
    }
}
