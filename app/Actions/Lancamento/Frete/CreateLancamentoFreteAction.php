<?php

namespace App\Actions\Lancamento\Frete;

use App\Services\Lancamento\Frete\LancamentoFreteService;

class CreateLancamentoFreteAction
{
    public function __construct(
        private readonly LancamentoFreteService $service,
    ) {}

    public function execute(array $data): array
    {
        return $this->service->execute($data);
    }
}
