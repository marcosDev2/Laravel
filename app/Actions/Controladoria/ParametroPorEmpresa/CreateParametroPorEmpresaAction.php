<?php

namespace App\Actions\Controladoria\ParametroPorEmpresa;

use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Support\Str;

class CreateParametroPorEmpresaAction
{
    public function __construct(
        private ParametroPorEmpresaRepository $repo,
        private EmpresaRepository $empresaRepo,
    )
    {
    }

    public function execute(array $data)
    {
        $empresa = $this->empresaRepo->getByPessoaUuid($data['uuid_pessoa']);

        return $this->repo->create([
            'uuid' => (string) Str::uuid(),
            'empresa_uuid' => $empresa->uuid,
            'uuid_pessoa' => $empresa->pessoa_uuid,
            'conta_fluxo_uuid' => $data['conta_fluxo_uuid'] ?? null,
            'taxa_juros' => $data['taxa_juros'],
            'taxa_multa' => $data['taxa_multa'],
            'tipo_juros' => $data['tipo_juros'],
        ]);
    }
}
