<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialGrupo;

use App\Models\Autorizacao\GrupoEmpresarial;
use App\Repositories\Autorizacao\GrupoEmpresarialGrupoRepository;

class SyncEmpresasAction
{
    public function __construct(
        private readonly GrupoEmpresarialGrupoRepository $repository,
    ) {
    }

    /**
     * Sincroniza as empresas (pessoas jurídicas) de um grupo empresarial.
     *
     * @param string $id UUID do grupo empresarial
     * @param array  $pessoaUuids Array de UUIDs de pessoas jurídicas
     */
    public function execute(string $id, array $pessoaUuids): array
    {
        $grupo = $this->repository->findByIdOrFail($id);

        // Remove empresas que não estão mais na lista
        $grupo->empresas()
            ->whereNotIn('pessoa_uuid', $pessoaUuids)
            ->delete();

        // Adiciona novas empresas (ignora duplicadas)
        foreach ($pessoaUuids as $pessoaUuid) {
            GrupoEmpresarial::firstOrCreate([
                'pessoa_uuid' => $pessoaUuid,
                'grupo_empresarial_uuid' => $grupo->uuid,
            ]);
        }

        return $this->repository->findByIdWithEmpresas($grupo->uuid);
    }
}
