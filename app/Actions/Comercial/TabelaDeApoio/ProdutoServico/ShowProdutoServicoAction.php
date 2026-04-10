<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico;

use App\Actions\Comercial\TabelaDeApoio\ProdutoServico\Concerns\FormatsProdutoServico;
use App\Repositories\Comercial\ProdutoServicoRepository;

class ShowProdutoServicoAction
{
    use FormatsProdutoServico;

    public function __construct(private readonly ProdutoServicoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->formatProdutoServico($this->repository->findByUuidForComercialOrFail($uuid))];
    }
}
