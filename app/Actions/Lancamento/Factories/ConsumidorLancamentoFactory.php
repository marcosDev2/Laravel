<?php

namespace App\Actions\Lancamento\Factories;

use App\Actions\Lancamento\Contratos\ConsomeLancamentoProdutoInterface;
use App\Actions\Lancamento\Support\LancamentoProdutoMap;
use App\Repositories\Lancamento\LancamentoRepository;
use RuntimeException;

class ConsumidorLancamentoFactory
{
    public function __construct(
        private readonly LancamentoRepository $repository,
    ) {}

    public function make(string $produtoUuid): ConsomeLancamentoProdutoInterface
    {
        $produto = $this->repository->findProdutoServicoByUuid($produtoUuid);

        if ($produto === null || ! (bool) $produto->ativo) {
            throw new RuntimeException('O produto informado nao esta ativo.');
        }

        $class = LancamentoProdutoMap::consumidor($produto->codigo ?? null)
            ?? LancamentoProdutoMap::consumidor($produto->nome ?? null);

        if (! is_string($class) || $class === '') {
            throw new RuntimeException('Fluxo de consumo ainda nao implementado.');
        }

        return app($class);
    }
}
