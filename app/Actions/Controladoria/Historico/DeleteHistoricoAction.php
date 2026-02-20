<?php

namespace App\Actions\Controladoria\Historico;

use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\FinanceiroCategoriaRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use DomainException;

class DeleteHistoricoAction
{
    public function __construct(
        private HistoricoRepository $repo,
        private FinanceiroCategoriaRepository $financeiroCategoriaRepo,
        private OperacaoPadraoEmpresaRepository $operacaoPadraoEmpresaRepo
    ) {
    }

    public function execute(string $uuid): void
    {
        $historico = $this->repo->findByUuid($uuid);
        
        if (!$historico) {
            throw new DomainException('Histórico não encontrado.');
        }

        if ($this->financeiroCategoriaRepo->existsByHistoricoUuid($historico->uuid)) {
            throw new DomainException('Não é possível excluir histórico vinculado a categoria financeira.');
        }

        if ($this->operacaoPadraoEmpresaRepo->existsByHistoricoUuid($historico->uuid)) {
            throw new DomainException('Não é possível excluir histórico vinculado a operação padrão.');
        }

        $this->repo->deleteByUuid($uuid);
    }
}
