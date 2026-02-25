<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialGrupo;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;

class CreateGrupoEmpresarialGrupoAction
{
    public function execute(array $data): GrupoEmpresarialGrupo
    {
        return GrupoEmpresarialGrupo::create([
            'nome' => $data['nome'],
        ]);
    }
}
