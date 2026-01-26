<?php

namespace Database\Seeders;

use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CentroDeCustoSeeder extends Seeder
{
    public function run(): void
    {
        $centroRepo = app(CentroDeCustoRepository::class);
        $empresaRepo = app(EmpresaRepository::class);

        $uuids = [
            'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            '22222222-2222-2222-2222-222222222222',
        ];

        $centroRepo->create([
            'uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9b',
            'empresa_id' => $empresaRepo->findByUuid($uuids[0])->id,
            'descricao' => 'Centro de Custo Estatico',
            'ativo' => true,
        ]);

        foreach ($uuids as $empresaUuid) {
            $empresa = $empresaRepo->findByUuid($empresaUuid);

            // Only proceed if the company exists
            if ($empresa) {
                $descricao = 'Centro padrão';

                // create
                $centroRepo->create([
                    'uuid' => (string) Str::uuid(),
                    'empresa_id' => $empresa->id,
                    'descricao' => $descricao,
                    'ativo' => true,
                ]);
            }
        }
    }
}
