<?php

namespace App\Actions\Autorizacao\PermissaoGrupo;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Repositories\Autorizacao\PermissaoGrupoRepository;

class UpdatePermissaoGrupoAction
{
    public function __construct(
        private readonly PermissaoGrupoRepository $repository,
    ) {
    }

    public function execute(string $id, array $data): PermissaoGrupo
    {
        $grupo = $this->repository->findByIdOrFail($id);

        $fields = [];

        if (array_key_exists('grupo_nome', $data)) {
            $fields['grupo_nome'] = $data['grupo_nome'];
        }

        if (array_key_exists('tipo_pessoa_permitido_uuid', $data)) {
            $fields['tipo_pessoa_permitido_uuid'] = $data['tipo_pessoa_permitido_uuid'];
        }

        if (array_key_exists('nivel_acesso', $data) && ! is_null($data['nivel_acesso'])) {
            $fields['nivel_acesso'] = $data['nivel_acesso'];
        }

        if (!empty($fields)) {
            $grupo->update($fields);
        }

        return $grupo->fresh();
    }
}
