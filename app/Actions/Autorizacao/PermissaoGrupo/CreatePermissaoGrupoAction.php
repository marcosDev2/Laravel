<?php

namespace App\Actions\Autorizacao\PermissaoGrupo;

use App\Models\Autorizacao\PermissaoGrupo;

class CreatePermissaoGrupoAction
{
    public function execute(array $data): PermissaoGrupo
    {
        return PermissaoGrupo::create([
            'grupo_nome' => $data['grupo_nome'],
        ]);
    }
}
