<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;

use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;

class CreateGrupoEmpresarialTipoPessoaPermitidoAction
{
    public function execute(array $data): GrupoEmpresarialTipoPessoaPermitido
    {
        return GrupoEmpresarialTipoPessoaPermitido::query()->create([
            'tipo' => $data['tipo'],
            'descricao' => $data['descricao'] ?? null,
            'coluna_validacao' => $data['coluna_validacao'],
            'ativo' => $data['ativo'] ?? true,
        ])->fresh();
    }
}
