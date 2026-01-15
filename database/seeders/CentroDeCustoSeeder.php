<?php

namespace Database\Seeders;

use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CentroDeCustoSeeder extends Seeder
{
    public function run(): void
    {
        $centroRepo = app(CentroDeCustoRepository::class);
        $empresaRepo = app(EmpresaRepository::class);

        $uuids = [
            '11111111-1111-1111-1111-111111111111',
            '22222222-2222-2222-2222-222222222222',
        ];

        foreach ($uuids as $empresaUuid) {
            $empresa = $empresaRepo->findByUuid($empresaUuid);
            $empresaId = $empresa?->id;

            // avoid duplicates by uuid / descricao combination
            $descricao = 'Centro padrão';

            // create
            $centroRepo->create([
                'uuid' => (string) Str::uuid(),
                'empresa_id' => $empresaId,
                'descricao' => $descricao,
                'ativo' => true,
            ]);
        }
    }
}
