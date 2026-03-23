<?php

namespace App\Actions\Comercial\Pipeline;

use App\Repositories\Comercial\PipelineRepository;

class ListPipelinePessoaAction
{
    public function __construct(private readonly PipelineRepository $repository)
    {
    }

    public function execute(array $params = []): array
    {
        return [
            'data' => $this->repository
                ->listEligiblePessoas($params['nome'] ?? null)
                ->map(fn ($pessoa) => [
                    'uuid' => $pessoa->uuid,
                    'nome' => $pessoa->nome,
                ])
                ->values()
                ->all(),
        ];
    }
}
