<?php

namespace App\Services\Controladoria;

use App\Models\Controladoria\CentroDeCusto;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Support\Concerns\HandlesEmpresaUuidInput;
use Illuminate\Support\Facades\DB;

class CentroDeCustoService
{
    use HandlesEmpresaUuidInput;

    public function __construct(
        protected CentroDeCustoRepository $centroDeCustoRepository,
        protected EmpresaRepository $empresaRepository
    ) {
    }

    public function create(array $data): CentroDeCusto
    {
        return DB::transaction(function () use ($data) {
            $centroDeCusto = $this->centroDeCustoRepository->create($data);

            $empresaUuids = $this->resolveEmpresaUuidsFromPayload($data) ?? [];

            if (!empty($empresaUuids)) {
                $empresas = $this->empresaRepository->getByUuids($empresaUuids);
                $centroDeCusto->empresas()->attach($empresas->pluck('id'));
            }

            return $centroDeCusto;
        });
    }

    public function update(CentroDeCusto $centroDeCusto, array $data): CentroDeCusto
    {
        return DB::transaction(function () use ($centroDeCusto, $data) {
            $this->centroDeCustoRepository->update($centroDeCusto, $data);

            $empresaUuids = $this->resolveEmpresaUuidsFromPayload($data);

            if ($empresaUuids !== null) {
                $empresas = $this->empresaRepository->getByUuids($empresaUuids);
                $empresaIds = $empresas->pluck('id');

                $pivots = $centroDeCusto->empresas()->get();

                // Activate or create
                foreach ($empresaIds as $empresaId) {
                    $pivot = $pivots->where('id', $empresaId)->first();
                    if ($pivot) {
                        $centroDeCusto->empresas()->updateExistingPivot($empresaId, ['ativo' => true]);
                    } else {
                        $centroDeCusto->empresas()->attach($empresaId, ['ativo' => true]);
                    }
                }

                // Deactivate
                $empresasToDeactivate = $pivots->whereNotIn('id', $empresaIds);
                foreach ($empresasToDeactivate as $empresa) {
                    $centroDeCusto->empresas()->updateExistingPivot($empresa->id, ['ativo' => false]);
                }
            }

            return $centroDeCusto;
        });
    }
}
