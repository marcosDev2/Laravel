<?php

namespace App\Actions\Posto;

use App\Actions\Lancamento\ListConsultaLancamentoAction;

class ConsultaLancamentoAction
{
    public function __construct(
        private readonly ListConsultaLancamentoAction $listAction
    ) {}

    public function execute(string $postoPessoaUuid, array $filters): array
    {
        return $this->listAction->execute($postoPessoaUuid, $filters);
    }
}
