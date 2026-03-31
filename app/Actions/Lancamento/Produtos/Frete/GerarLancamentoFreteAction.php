<?php

namespace App\Actions\Lancamento\Produtos\Frete;

use App\Actions\Lancamento\Contratos\GeraLancamentoProdutoInterface;
use App\Actions\Lancamento\Core\GerarLancamentoPadraoAction;
use App\Actions\Lancamento\DTOs\LancamentoData;

class GerarLancamentoFreteAction implements GeraLancamentoProdutoInterface
{
    public function __construct(
        private readonly FreteLancamentoValidator $validator,
        private readonly GerarLancamentoPadraoAction $core,
    ) {}

    public function execute(LancamentoData $data): array
    {
        $this->validator->execute($data);

        return $this->core->execute($data);
    }
}
