<?php

namespace App\Actions\Controladoria\Historico;

use App\Repositories\Controladoria\HistoricoRepository;
use DomainException;

class DeleteHistoricoAction
{
    public function __construct(private HistoricoRepository $repo)
    {
    }

    public function execute(string $uuid): void
    {
        $historico = $this->repo->findByUuid($uuid);
        
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        $this->repo->deleteByUuid($uuid);
    }
}
