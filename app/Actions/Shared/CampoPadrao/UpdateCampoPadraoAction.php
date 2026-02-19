<?php

namespace App\Actions\Shared\CampoPadrao;

use App\Repositories\Shared\CampoPadraoRepository;
use DomainException;

class UpdateCampoPadraoAction
{
    public function __construct(private CampoPadraoRepository $repo)
    {
    }

    public function execute(string $uuid, array $data)
    {
        $updated = $this->repo->updateByUuid($uuid, $data);

        if (!$updated) {
            throw new DomainException('Campo padrão não encontrado.');
        }

        return $updated;
    }
}
