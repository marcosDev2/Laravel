<?php

namespace App\Actions\Controladoria\ParametroGlobal;

use App\Repositories\Controladoria\ParametroGlobalRepository;
use DomainException;

class UpdateParametroGlobalAction
{
    public function __construct(private ParametroGlobalRepository $repo)
    {
    }

    public function execute(string $uuid, array $data)
    {
        $updated = $this->repo->updateByUuid($uuid, $data);

        if (!$updated) {
            throw new DomainException('Parâmetro global não encontrado.');
        }

        return $updated;
    }
}
