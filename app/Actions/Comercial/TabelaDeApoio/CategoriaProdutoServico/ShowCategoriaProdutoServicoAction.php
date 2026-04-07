<?php

namespace App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico;

use App\Repositories\Comercial\CategoriaProdutoServicoRepository;

class ShowCategoriaProdutoServicoAction
{
    public function __construct(private readonly CategoriaProdutoServicoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
