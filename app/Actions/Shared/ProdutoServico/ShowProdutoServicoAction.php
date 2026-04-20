<?php

namespace App\Actions\Shared\ProdutoServico;

use App\Repositories\Comercial\ProdutoServicoRepository;

class ShowProdutoServicoAction
{
    public function __construct(private readonly ProdutoServicoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
