<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Services\Controladoria\Contabilidade\GestaoContabil\LancamentoService;

class CreateLancamentoPorContaAction
{
    use FormatsLancamento;

    public function __construct(private LancamentoService $service)
    {
    }

    public function execute(array $payload): array
    {
        $lancamento = $this->service->createFromContas($payload);

        return ['data' => $this->formatLancamento($lancamento)];
    }
}
