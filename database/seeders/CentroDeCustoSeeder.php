<?php

namespace Database\Seeders;

use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\EmpresaCentroDeCusto;
use App\Models\Crm\Empresa;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CentroDeCustoSeeder extends Seeder
{
    public function run(): void
    {
        $centroRepo = app(CentroDeCustoRepository::class);

        $empresaUuids = [
            'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9f',
            '22222222-2222-2222-2222-222222222222',
        ];

        $empresas = Empresa::query()
            ->whereIn('uuid', $empresaUuids)
            ->get()
            ->keyBy('uuid');

        $centroEstatico = CentroDeCusto::query()->updateOrCreate(
            ['uuid' => 'a4e7b7c4-9a4a-4a7f-8c3a-1b7b3b7a2b9b'],
            [
                'descricao' => 'Centro de Custo Estatico',
                'ativo' => true,
            ]
        );

        foreach ($empresas as $empresa) {
            $this->attachEmpresaAoCentro($centroEstatico, $empresa);
        }

        foreach ($empresaUuids as $empresaUuid) {
            $empresa = $empresas->get($empresaUuid);
            if (! $empresa) {
                continue;
            }

            $centro = CentroDeCusto::query()
                ->where('descricao', 'Centro padrão')
                ->whereHas('empresaCentroDeCustos', fn ($query) => $query->where('empresa_uuid', $empresa->uuid))
                ->first();

            if (! $centro) {
                $centro = $centroRepo->create([
                    'uuid' => (string) Str::uuid(),
                    'descricao' => 'Centro padrão',
                    'ativo' => true,
                ]);
            }

            $this->attachEmpresaAoCentro($centro, $empresa);
        }
    }

    private function attachEmpresaAoCentro(CentroDeCusto $centro, Empresa $empresa): void
    {
        EmpresaCentroDeCusto::query()->updateOrCreate(
            [
                'empresa_uuid' => $empresa->uuid,
                'centro_de_custo_uuid' => $centro->uuid,
            ],
            [
                'uuid_pessoa' => $empresa->pessoa_uuid,
                'ativo' => true,
            ]
        );
    }
}
