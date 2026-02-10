<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\EmpresaCentroDeCusto;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Support\Concerns\HandlesEmpresaUuidInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCentroDeCustoAction
{
    use HandlesEmpresaUuidInput;

    public function __construct(
        private CentroDeCustoRepository $centroDeCustoRepository,
        private EmpresaRepository $empresaRepository
    ) {
    }

    public function execute(array $data): CentroDeCusto
    {
        return DB::transaction(function () use ($data) {
            $centroDeCusto = $this->centroDeCustoRepository->create($data);

            $empresaUuids = $this->resolveEmpresaUuidsFromPayload($data) ?? [];

            if (!empty($empresaUuids)) {
                $empresas = $this->empresaRepository->getByUuids($empresaUuids);
                foreach ($empresas as $empresa) {
                    EmpresaCentroDeCusto::create([
                        'uuid' => (string) Str::uuid(),
                        'empresa_uuid' => $empresa->uuid,
                        'centro_de_custo_uuid' => $centroDeCusto->uuid,
                        'ativo' => true,
                    ]);
                }
            }

            return $centroDeCusto;
        });
    }
}
