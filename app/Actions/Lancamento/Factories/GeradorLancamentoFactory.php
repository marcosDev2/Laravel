<?php

namespace App\Actions\Lancamento\Factories;

use App\Actions\Lancamento\Contratos\GeraLancamentoProdutoInterface;
use App\Actions\Lancamento\Support\LancamentoProdutoMap;
use App\Repositories\Lancamento\LancamentoRepository;
use RuntimeException;

class GeradorLancamentoFactory
{
    public function __construct(
        private readonly LancamentoRepository $repository,
    ) {}

    public function make(string $produtoUuid): GeraLancamentoProdutoInterface
    {
        $produto = $this->repository->findProdutoServicoByUuid($produtoUuid);

        if ($produto === null || ! (bool) $produto->ativo) {
            throw new RuntimeException('O produto informado nao esta ativo.');
        }

        $class = LancamentoProdutoMap::gerador($produto->codigo ?? null)
            ?? LancamentoProdutoMap::gerador($produto->nome ?? null);

        if (! is_string($class) || $class === '') {
            throw new RuntimeException('Nao existe gerador cadastrado para o produto informado.');
        }

        return app($class);
    }
}
