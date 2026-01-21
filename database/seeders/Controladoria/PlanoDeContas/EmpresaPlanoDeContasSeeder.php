<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use App\Models\Controladoria\PlanoDeContas;
<<<<<<< HEAD
use Database\Seeders\Support\EnsuresEmpresas;
=======
use App\Models\Crm\Empresa;
>>>>>>> develop
use Illuminate\Database\Seeder;

class EmpresaPlanoDeContasSeeder extends Seeder
{
    use EnsuresEmpresas;

    public function run(): void
    {
        $empresas = $this->ensureEmpresas(3)->take(3);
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
