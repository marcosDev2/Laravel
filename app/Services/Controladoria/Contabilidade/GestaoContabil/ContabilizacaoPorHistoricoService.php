<?php

namespace App\Services\Controladoria\Contabilidade\GestaoContabil;

use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use DomainException;

class ContabilizacaoPorHistoricoService
{
    public function __construct(
        private readonly LancamentoService $lancamentoService,
    ) {
    }

    public function contabilizar(array $payload): Lancamento
    {
        if (empty($payload['historico_uuid'])) {
            throw new DomainException('Histórico obrigatório para contabilização.');
        }

        if (!isset($payload['data_lancamento']) || !$payload['data_lancamento']) {
            throw new DomainException('Data de lançamento obrigatória.');
        }

        $valor = (float) ($payload['valor'] ?? 0);
        if ($valor <= 0) {
            throw new DomainException('Valor deve ser maior que zero.');
        }

        return $this->lancamentoService->createFromHistorico($payload);
    }
}
