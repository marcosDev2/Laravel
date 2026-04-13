<?php

namespace App\Actions\Lancamento\IntegracaoAcesso;

use App\Repositories\Lancamento\IntegracaoAcessoRepository;

class ShowIntegracaoAcessoAction
{
    use FormatsIntegracaoAcesso;

    public function __construct(
        private readonly IntegracaoAcessoRepository $repository,
    ) {
    }

    public function execute(string $uuid): array
    {
        return $this->formatAcesso($this->repository->findByUuidOrFail($uuid));
    }
}
