<?php

namespace App\Actions\Controladoria\ParametroPorEmpresa;

use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use App\Repositories\Crm\EmpresaRepository;
use DomainException;

class UpdateParametroPorEmpresaAction
{
    public function __construct(
        private ParametroPorEmpresaRepository $repo,
        private EmpresaRepository $empresaRepo,
    )
    {
    }

    public function execute(string $uuid, array $data)
    {
        if (array_key_exists('uuid_pessoa', $data)) {
            $empresa = $this->empresaRepo->getByPessoaUuid($data['uuid_pessoa']);
            $data['empresa_uuid'] = $empresa->uuid;
            $data['uuid_pessoa'] = $empresa->pessoa_uuid;
        }

        $updated = $this->repo->updateByUuid($uuid, $data);

        if (!$updated) {
            throw new DomainException('Parâmetro por empresa não encontrado.');
        }

        return $updated;
    }
}
