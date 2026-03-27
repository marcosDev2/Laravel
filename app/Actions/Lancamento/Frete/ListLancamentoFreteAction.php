<?php

namespace App\Actions\Lancamento\Frete;

use App\Services\Lancamento\Frete\LancamentoFreteQueryService;

class ListLancamentoFreteAction
{
    public function __construct(
        private readonly LancamentoFreteQueryService $service,
    ) {}

    public function execute(string $postoPessoaUuid, array $filters): array
    {
        return $this->service->execute($postoPessoaUuid, $filters);
    }
}
