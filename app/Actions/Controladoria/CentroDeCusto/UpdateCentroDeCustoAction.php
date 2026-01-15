<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use DomainException;

class UpdateCentroDeCustoAction
{
    public function __construct(
        private CentroDeCustoRepository $repo,
        private EmpresaRepository $empresaRepo
    ) {}

    public function execute(string $uuid, array $data)
    {
        $model = $this->repo->findByUuid($uuid);
        if (!$model) {
            throw new DomainException('Centro de custo não encontrado.');
        }

        $empresaId = $model->empresa_id;
        if (array_key_exists('empresa_uuid', $data)) {
            if ($data['empresa_uuid']) {
                $empresa = $this->empresaRepo->findByUuid($data['empresa_uuid']);
                if (!$empresa) {
                    throw new DomainException("Empresa não encontrada: {$data['empresa_uuid']}");
                }
                $empresaId = $empresa->id;
            } else {
                $empresaId = null;
            }
        }

        $payload = [
            'empresa_id' => $empresaId,
        ];

        if (array_key_exists('descricao', $data)) {
            $payload['descricao'] = $data['descricao'];
        }
        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        return $this->repo->updateByUuid($uuid, $payload);
    }
}
