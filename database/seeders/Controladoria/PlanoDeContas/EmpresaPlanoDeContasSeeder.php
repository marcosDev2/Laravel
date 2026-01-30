<?php

namespace Database\Seeders\Controladoria\PlanoDeContas;

use App\Models\Controladoria\EmpresaPlanoDeContas;
use App\Models\Controladoria\PlanoDeContas;
use Database\Seeders\Support\EnsuresEmpresas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EmpresaPlanoDeContasSeeder extends Seeder
{
    use EnsuresEmpresas;

    public function run(): void
    {
        $empresas = $this->ensureEmpresas(3)->take(3);
        $planos = PlanoDeContas::query()->get(['uuid']);

        foreach ($empresas as $empresa) {
            foreach ($planos as $plano) {
                EmpresaPlanoDeContas::query()->updateOrCreate(
                    [
                        'empresa_uuid' => $empresa->uuid,
                        'plano_de_contas_uuid' => $plano->uuid,
                    ],
                    [
                        'uuid' => (string) Str::uuid(),
                        'ativo' => true,
                    ]
                );
            }
        }
    }
}
