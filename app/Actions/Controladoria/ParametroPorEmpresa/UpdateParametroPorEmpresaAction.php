<?php

namespace App\Actions\Controladoria\ParametroPorEmpresa;

use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use DomainException;

class UpdateParametroPorEmpresaAction
{
    public function __construct(private ParametroPorEmpresaRepository $repo)
    {
    }

    public function execute(string $uuid, array $data)
    {
        $updated = $this->repo->updateByUuid($uuid, $data);

        if (!$updated) {
            throw new DomainException('Parâmetro por empresa não encontrado.');
        }

        return $updated;
    }
}
