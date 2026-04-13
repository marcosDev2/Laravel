<?php

namespace App\Actions\Autorizacao\PermissaoGrupo;

use App\Models\Autorizacao\PermissaoGrupo;
use Illuminate\Support\Facades\DB;

class CreatePermissaoGrupoAction
{
    public function execute(array $data): PermissaoGrupo
    {
        return DB::transaction(function () use ($data): PermissaoGrupo {
            $grupo = PermissaoGrupo::create([
                'grupo_nome' => $data['grupo_nome'],
                'tipo_pessoa_permitido_uuid' => $data['tipo_pessoa_permitido_uuid'] ?? null,
                'nivel_acesso' => $data['nivel_acesso'] ?? 1,
            ]);

            $grupo->permissoes()->sync(array_values(array_unique($data['permissao_ids'])));

            return $grupo->load(['permissoes', 'permissoesDesign']);
        });
    }
}
