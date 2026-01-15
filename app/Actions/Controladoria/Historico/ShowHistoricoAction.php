<?php

namespace App\Actions\Controladoria\Historico;

use App\Repositories\Controladoria\HistoricoRepository;
use DomainException;

class ShowHistoricoAction
{
    public function __construct(private HistoricoRepository $repo)
    {
    }

    public function execute(string $uuid): array
    {
        $historico = $this->repo->findByUuid($uuid);
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        return ['data' => $historico];
    }
}
