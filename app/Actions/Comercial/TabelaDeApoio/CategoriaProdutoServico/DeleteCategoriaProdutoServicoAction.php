<?php

namespace App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico;

use App\Repositories\Comercial\CategoriaProdutoServicoRepository;
use Illuminate\Support\Facades\DB;

class DeleteCategoriaProdutoServicoAction
{
    public function __construct(private readonly CategoriaProdutoServicoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $categoriaProdutoServico = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(fn () => $this->repository->delete($categoriaProdutoServico));
    }
}
