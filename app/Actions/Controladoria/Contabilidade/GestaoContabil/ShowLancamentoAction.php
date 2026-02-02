<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use DomainException;

class ShowLancamentoAction
{
    use FormatsLancamento;

    public function __construct(private LancamentoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $lancamento = $this->repository->findByUuid($uuid);
        if (!$lancamento) {
            throw new DomainException('Lançamento não encontrado.');
        }

        return ['data' => $this->formatLancamento($lancamento)];
    }
}
