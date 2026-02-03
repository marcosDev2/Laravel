<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use DomainException;

class DeleteLancamentoAction
{
    public function __construct(private LancamentoRepository $lancamentoRepo)
    {
    }

    public function execute(string $uuid): void
    {
        $lancamento = $this->lancamentoRepo->findByUuid($uuid);
        if (!$lancamento) {
            throw new DomainException('Lançamento não encontrado.');
        }

        $this->lancamentoRepo->deleteByUuid($uuid);
    }
}
