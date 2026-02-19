<?php

namespace App\Actions\Shared\CampoPadrao;

use App\Repositories\Shared\CampoPadraoRepository;
use DomainException;

class DeleteCampoPadraoAction
{
    public function __construct(private CampoPadraoRepository $repo)
    {
    }

    public function execute(string $uuid): void
    {
        $model = $this->repo->findByUuid($uuid);

        if (!$model) {
            throw new DomainException('Campo padrão não encontrado.');
        }

        $this->repo->deleteByUuid($uuid);
    }
}
