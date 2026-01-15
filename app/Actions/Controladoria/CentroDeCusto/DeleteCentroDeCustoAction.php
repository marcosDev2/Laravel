<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Repositories\Controladoria\CentroDeCustoRepository;
use DomainException;

class DeleteCentroDeCustoAction
{
    public function __construct(private CentroDeCustoRepository $repo) {}

    public function execute(string $uuid): void
    {
        $model = $this->repo->findByUuid($uuid);
        if (!$model) {
            throw new DomainException('Centro de custo não encontrado.');
        }

        $this->repo->deleteByUuid($uuid);
    }
}
