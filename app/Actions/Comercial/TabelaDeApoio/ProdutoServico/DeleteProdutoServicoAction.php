<?php

namespace App\Actions\Comercial\TabelaDeApoio\ProdutoServico;

use App\Repositories\Comercial\ProdutoServicoRepository;
use Illuminate\Support\Facades\DB;

class DeleteProdutoServicoAction
{
    public function __construct(private readonly ProdutoServicoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $produtoServico = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(fn () => $this->repository->delete($produtoServico));
    }
}
