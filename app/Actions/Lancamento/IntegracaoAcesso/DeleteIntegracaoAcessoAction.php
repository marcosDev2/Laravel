<?php

namespace App\Actions\Lancamento\IntegracaoAcesso;

use App\Repositories\Lancamento\IntegracaoAcessoRepository;

class DeleteIntegracaoAcessoAction
{
    public function __construct(
        private readonly IntegracaoAcessoRepository $repository,
    ) {
    }

    public function execute(string $uuid): void
    {
        $this->repository->deactivate($this->repository->findByUuidOrFail($uuid));
    }
}
