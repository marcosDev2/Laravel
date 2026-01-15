<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateCentroDeCustoAction
{
    public function __construct(
        private CentroDeCustoRepository $repo,
        private EmpresaRepository $empresaRepo
    ) {}

    public function execute(array $data)
    {
        $empresaId = null;
        if (!empty($data['empresa_uuid'])) {
            $empresa = $this->empresaRepo->findByUuid($data['empresa_uuid']);
            if (!$empresa) {
                throw new DomainException("Empresa não encontrada: {$data['empresa_uuid']}");
            }
            $empresaId = $empresa->id;
        }

        $payload = [
            'uuid' => (string) Str::uuid(),
            'empresa_id' => $empresaId,
            'descricao' => $data['descricao'] ?? null,
            'ativo' => $data['ativo'] ?? true,
        ];

        return $this->repo->create($payload);
    }
}
