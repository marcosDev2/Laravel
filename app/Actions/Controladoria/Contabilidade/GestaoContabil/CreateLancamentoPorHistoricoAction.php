<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Services\Controladoria\Contabilidade\GestaoContabil\LancamentoService;

class CreateLancamentoPorHistoricoAction
{
    use FormatsLancamento;

    public function __construct(private LancamentoService $service)
    {
    }

    public function execute(array $payload): array
    {
        $lancamento = $this->service->createFromHistorico($payload);

        return ['data' => $this->formatLancamento($lancamento)];
    }
}
