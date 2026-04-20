<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Actions\Shared\Lancamento\ListLancamentoLogsAction;

class ListConferenciaLogsAction
{
    public function __construct(
        private readonly ListLancamentoLogsAction $action
    ) {
    }

    public function execute(string $lancamentoItemUuid): array
    {
        return $this->action->execute($lancamentoItemUuid);
    }
}
