<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Pessoa\Empresa;
use Illuminate\Database\Seeder;

class EmpresaPlanoDeContasSeeder extends Seeder
{
    public function run(): void
    {
        $empresas = Empresa::query()->take(3)->get(); // ou filtra por uuid
        $planos = PlanoDeContas::query()->get(['id']);

        foreach ($empresas as $empresa) {
            foreach ($planos as $plano) {
                EmpresaPlanoDeContas::query()->updateOrCreate(
                    [
                        'empresa_id' => $empresa->id,
                        'plano_de_contas_id' => $plano->id,
                    ],
                    [
                        'ativo' => true,
                    ]
                );
            }
        }
    }
}
