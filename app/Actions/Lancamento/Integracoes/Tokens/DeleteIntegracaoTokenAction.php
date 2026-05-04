<?php

namespace App\Actions\Lancamento\Integracoes\Tokens;

use App\Repositories\Lancamento\IntegracaoTokenRepository;

class DeleteIntegracaoTokenAction
{
    public function __construct(
        private readonly IntegracaoTokenRepository $repository,
    ) {
    }

    public function execute(string $uuid, ?string $invalidatedBy): void
    {
        $token = $this->repository->findByUuidOrFail($uuid);

        $this->repository->invalidate($token, $invalidatedBy);
    }
}
