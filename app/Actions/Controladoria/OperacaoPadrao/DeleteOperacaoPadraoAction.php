<?php

namespace App\Actions\Controladoria\OperacaoPadrao;

use App\Repositories\Controladoria\OperacaoPadraoRepository;
use DomainException;

class DeleteOperacaoPadraoAction
{
    public function __construct(private OperacaoPadraoRepository $repo)
    {
    }

    public function execute(string $uuid): void
    {
        $model = $this->repo->findByUuid($uuid);
        if (!$model) {
            throw new DomainException('Operação padrão não encontrada.');
        }

        $this->repo->deleteByUuid($uuid);
    }
}
