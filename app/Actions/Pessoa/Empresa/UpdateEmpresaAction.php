<?php

namespace App\Actions\Pessoa\Empresa;

use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use Illuminate\Support\Facades\DB;

class UpdateEmpresaAction
{
    public function __construct(
        private EmpresaRepository $repo
    ) {}

    public function execute(string $uuid, array $data): array
    {
        $empresa = $this->repo->findByUuidOrFail($uuid);

        return DB::transaction(function () use ($empresa, $data) {
            $empresa = $this->repo->update($empresa, $data);

            return [
                'uuid' => $empresa->uuid,
                'pessoa_id' => $empresa->pessoa_id,
                'ativo' => $empresa->ativo,
                'pessoa' => $empresa->pessoa ? [
                    'uuid' => $empresa->pessoa->uuid,
                    'nome' => $empresa->pessoa->nome,
                    'cpf_cnpj' => $empresa->pessoa->cpf_cnpj,
                ] : null,
            ];
        });
    }
}
