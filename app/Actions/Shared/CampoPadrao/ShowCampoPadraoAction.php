<?php

namespace App\Actions\Shared\CampoPadrao;

use App\Repositories\Shared\CampoPadraoRepository;
use DomainException;

class ShowCampoPadraoAction
{
    public function __construct(private CampoPadraoRepository $repo)
    {
    }

    public function execute(string $uuid): array
    {
        $model = $this->repo->findByUuid($uuid);

        if (!$model) {
            throw new DomainException('Campo padrão não encontrado.');
        }

        return ['data' => $model];
    }
}
