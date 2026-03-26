<?php

namespace App\Actions\Posto;

use App\Actions\Lancamento\Frete\ListLancamentoFreteAction;

class ConsultaLancamentoAction
{
    public function __construct(
        private readonly ListLancamentoFreteAction $listAction
    ) {}

    public function execute(array $filters = []): array
    {
        return $this->listAction->execute($filters);
    }
}
