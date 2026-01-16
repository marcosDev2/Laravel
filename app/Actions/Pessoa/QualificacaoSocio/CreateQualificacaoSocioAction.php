<?php

namespace App\Actions\Pessoa\QualificacaoSocio;

use App\Models\Pessoa\QualificacaoSocio;
use Illuminate\Support\Str;

class CreateQualificacaoSocioAction
{
    public function execute(array $data): QualificacaoSocio
    {
        return QualificacaoSocio::create([
            'uuid' => (string) Str::uuid(),
            'nome' => $data['nome'],
            'ativo' => $data['ativo'] ?? true,
        ]);
    }
}
