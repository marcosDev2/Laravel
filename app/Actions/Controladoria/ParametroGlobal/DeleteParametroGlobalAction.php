<?php

namespace App\Actions\Controladoria\ParametroGlobal;

use App\Repositories\Controladoria\ParametroGlobalRepository;
use DomainException;

class DeleteParametroGlobalAction
{
    public function __construct(private ParametroGlobalRepository $repo)
    {
    }

    public function execute(string $uuid): void
    {
        $model = $this->repo->findByUuid($uuid);

        if (!$model) {
            throw new DomainException('Parâmetro global não encontrado.');
        }

        $this->repo->deleteByUuid($uuid);
    }
}
