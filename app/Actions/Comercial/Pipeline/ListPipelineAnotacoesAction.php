<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Repositories\Comercial\PipelineRepository;

class ListPipelineAnotacoesAction
{
    use FormatsPipeline;

    public function __construct(private readonly PipelineRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $pipeline = $this->repository->findByUuidOrFail($uuid);
        $pipeline->load(['anotacoes.usuario', 'anotacoes.anexos']);

        return [
            'data' => $pipeline->anotacoes
                ->sortByDesc('created_at')
                ->values()
                ->map(fn ($anotacao) => $this->formatAnotacao($anotacao))
                ->all(),
        ];
    }
}
