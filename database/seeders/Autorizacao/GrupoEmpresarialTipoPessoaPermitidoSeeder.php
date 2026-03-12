<?php

namespace Database\Seeders\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use Illuminate\Database\Seeder;

class GrupoEmpresarialTipoPessoaPermitidoSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            [
                'tipo' => 'transportadora',
                'descricao' => 'Permite vincular pessoas do tipo transportadora',
                'coluna_validacao' => 'transportadora',
                'ativo' => true,
            ],
            [
                'tipo' => 'posto',
                'descricao' => 'Permite vincular pessoas do tipo posto',
                'coluna_validacao' => 'posto',
                'ativo' => true,
            ],
            [
                'tipo' => 'empresa',
                'descricao' => 'Permite vincular pessoas do tipo empresa',
                'coluna_validacao' => 'empresa',
                'ativo' => true,
            ],
        ];

        foreach ($tipos as $payload) {
            GrupoEmpresarialTipoPessoaPermitido::query()->updateOrCreate(
                ['tipo' => $payload['tipo']],
                $payload
            );
        }

        $this->command?->info('Tipos de pessoas permitidos semeados com sucesso.');
    }
}
