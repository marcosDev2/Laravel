<?php

namespace App\Actions\Posto;

use App\Actions\Lancamento\Produtos\Frete\ListLancamentoFreteAction;

class ConsultaLancamentoAction
{
    public function __construct(
        private readonly ListLancamentoFreteAction $listAction
    ) {}

    public function execute(string $postoPessoaUuid, array $filters): array
    {
        return $this->listAction->execute($postoPessoaUuid, $filters);
    }
}
