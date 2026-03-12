<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialGrupo;

use App\Models\Autorizacao\GrupoEmpresarial;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;

class CreateGrupoEmpresarialGrupoAction
{
    public function execute(array $data): GrupoEmpresarialGrupo
    {
        $grupo = GrupoEmpresarialGrupo::create([
            'nome' => $data['nome'],
            'tipo_pessoa_permitido_uuid' => $data['tipo_pessoa_permitido_uuid'] ?? null,
        ]);

        foreach (array_unique($data['pessoa_uuids'] ?? []) as $pessoaUuid) {
            GrupoEmpresarial::firstOrCreate([
                'pessoa_uuid' => $pessoaUuid,
                'grupo_empresarial_uuid' => $grupo->uuid,
            ]);
        }

        return $grupo->fresh();
    }
}
