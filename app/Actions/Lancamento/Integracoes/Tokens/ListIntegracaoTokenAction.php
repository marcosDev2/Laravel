<?php

namespace App\Actions\Lancamento\Integracoes\Tokens;

use App\Repositories\Lancamento\IntegracaoTokenRepository;

class ListIntegracaoTokenAction
{
    use FormatsIntegracaoToken;

    public function __construct(
        private readonly IntegracaoTokenRepository $repository,
    ) {
    }

    public function execute(array $filters)
    {
        return $this->repository
            ->paginate($filters, (int) ($filters['per_page'] ?? 15))
            ->through(fn ($token) => $this->formatToken($token));
    }
}
