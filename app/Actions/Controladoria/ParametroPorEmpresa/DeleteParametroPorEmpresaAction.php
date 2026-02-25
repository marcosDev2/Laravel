<?php

namespace App\Actions\Controladoria\ParametroPorEmpresa;

use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use DomainException;

class DeleteParametroPorEmpresaAction
{
    public function __construct(private ParametroPorEmpresaRepository $repo)
    {
    }

    public function execute(string $uuid): void
    {
        $model = $this->repo->findByUuid($uuid);

        if (!$model) {
            throw new DomainException('Parâmetro por empresa não encontrado.');
        }

        $this->repo->deleteByUuid($uuid);
    }
}
