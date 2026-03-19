<?php

namespace App\Actions\Controladoria\ParametroPorEmpresa;

use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use Illuminate\Support\Str;

class CreateParametroPorEmpresaAction
{
    public function __construct(private ParametroPorEmpresaRepository $repo)
    {
    }

    public function execute(array $data)
    {
        return $this->repo->create([
            'uuid' => (string) Str::uuid(),
            'empresa_uuid' => $data['empresa_uuid'],
            'conta_fluxo_uuid' => $data['conta_fluxo_uuid'] ?? null,
            'taxa_juros' => $data['taxa_juros'],
            'taxa_multa' => $data['taxa_multa'],
            'tipo_juros' => $data['tipo_juros'],
        ]);
    }
}
