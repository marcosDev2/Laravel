<?php

namespace App\Actions\Lancamento\Integracoes\Tokens;

use App\Repositories\Lancamento\IntegracaoTokenRepository;

class CreateIntegracaoTokenAction
{
    use FormatsIntegracaoToken;

    public function __construct(
        private readonly IntegracaoTokenRepository $repository,
    ) {
    }

    public function execute(array $data, ?string $createdBy): array
    {
        $result = $this->repository->create($data, array_values($data['produto_uuids'] ?? []), $createdBy);
        $formatted = $this->formatToken($result['token']);

        $formatted['token_type'] = 'Bearer';
        $formatted['access_token'] = $result['plain_text_token'];

        return $formatted;
    }
}
