<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\EmpresaCentroDeCusto;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use Illuminate\Support\Facades\DB;

class CreateCentroDeCustoAction
{
    public function __construct(
        private CentroDeCustoRepository $centroDeCustoRepository,
        private EmpresaRepository $empresaRepository
    ) {
    }

    public function execute(array $data): CentroDeCusto
    {
        return DB::transaction(function () use ($data) {
            $centroDeCusto = $this->centroDeCustoRepository->create($data);

            if (!empty($data['empresa_uuids'])) {
                $empresas = $this->empresaRepository->getByUuids($data['empresa_uuids']);
                foreach ($empresas as $empresa) {
                    EmpresaCentroDeCusto::create([
                        'empresa_id' => $empresa->id,
                        'centro_de_custo_id' => $centroDeCusto->id,
                        'ativo' => true,
                    ]);
                }
            }

            return $centroDeCusto;
        });
    }
}
