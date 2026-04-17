<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Models\Controladoria\CentroDeCusto;
use App\Models\Controladoria\EmpresaCentroDeCusto;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

            $uuidPessoas = array_values(array_unique(array_filter(
                (array) ($data['uuid_pessoas'] ?? []),
                static fn ($uuid): bool => is_string($uuid) && trim($uuid) !== ''
            )));

            if (!empty($uuidPessoas)) {
                $empresas = $this->empresaRepository->getByPessoaUuids($uuidPessoas);
                foreach ($empresas as $empresa) {
                    EmpresaCentroDeCusto::create([
                        'uuid' => (string) Str::uuid(),
                        'empresa_uuid' => $empresa->uuid,
                        'uuid_pessoa' => $empresa->pessoa_uuid,
                        'centro_de_custo_uuid' => $centroDeCusto->uuid,
                        'ativo' => true,
                    ]);
                }
            }

            return $centroDeCusto;
        });
    }
}
