<?php

namespace App\Actions\Pessoa\GrupoEmpresarial;

use App\Models\Pessoa\GrupoEmpresarial;
use Illuminate\Support\Str;

class CreateGrupoEmpresarialAction
{
    public function execute(array $data): GrupoEmpresarial
    {
        return GrupoEmpresarial::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
