<?php

namespace App\Actions\Crm\QualificacaoSocio;

use App\Models\Crm\QualificacaoSocio;
use Illuminate\Support\Str;

class CreateQualificacaoSocioAction
{
    public function execute(array $data): QualificacaoSocio
    {
        return QualificacaoSocio::create([
            'uuid' => (string) Str::uuid(),
            'codigo' => $data['codigo'],
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
