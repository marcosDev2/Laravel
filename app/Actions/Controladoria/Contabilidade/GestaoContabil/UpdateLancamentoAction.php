<?php

namespace App\Actions\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\Concerns\FormatsLancamento;
use App\Services\Controladoria\Contabilidade\GestaoContabil\LancamentoService;

class UpdateLancamentoAction
{
    use FormatsLancamento;

    public function __construct(private LancamentoService $service)
    {
    }

    public function execute(string $uuid, array $payload): array
    {
        $lancamento = $this->service->updateLancamento($uuid, $payload);

        return ['data' => $this->formatLancamento($lancamento)];
    }
}
