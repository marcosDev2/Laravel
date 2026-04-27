<?php

namespace App\Actions\Lancamento\IntegracaoToken;

use App\Repositories\Lancamento\IntegracaoTokenRepository;

class ShowIntegracaoTokenAction
{
    use FormatsIntegracaoToken;

    public function __construct(
        private readonly IntegracaoTokenRepository $repository,
    ) {
    }

    public function execute(string $uuid): array
    {
        return $this->formatToken($this->repository->findByUuidOrFail($uuid));
    }
}
