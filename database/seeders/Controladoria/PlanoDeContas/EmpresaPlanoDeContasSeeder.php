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
                $vinculo = EmpresaPlanoDeContas::query()->firstOrNew([
                    'empresa_uuid' => $empresa->uuid,
                    'plano_de_contas_uuid' => $plano->uuid,
                ]);

                if (! $vinculo->exists) {
                    $vinculo->uuid = (string) Str::uuid();
                }

                $vinculo->fill([
                    'uuid_pessoa' => $empresa->pessoa_uuid,
                    'ativo' => true,
                ]);

                $vinculo->save();
            }
        }
    }
}
