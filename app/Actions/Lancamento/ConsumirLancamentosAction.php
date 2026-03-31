<?php

namespace App\Actions\Lancamento;

use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Actions\Lancamento\Factories\ConsumidorLancamentoFactory;
use App\Actions\Lancamento\Validators\ValidarConsumoLancamentoPadraoAction;

class ConsumirLancamentosAction
{
    public function __construct(
        private readonly ValidarConsumoLancamentoPadraoAction $validator,
        private readonly ConsumidorLancamentoFactory $factory,
    ) {}

    public function execute(ConsumoLancamentoData $data): array
    {
        $data = $this->validator->execute($data);

        return $this->factory->make($data->produtoUuid)->execute($data);
    }
}
