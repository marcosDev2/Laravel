<?php

namespace App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil;

use App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil\Concerns\FormatsPipelineSlaFunil;
use App\Repositories\Comercial\PipelineSlaFunilRepository;
use App\Support\Comercial\PipelineFunilCatalog;

class ListPipelineSlaFunilAction
{
    use FormatsPipelineSlaFunil;

    public function __construct(private readonly PipelineSlaFunilRepository $repository)
    {
    }

    public function execute(): array
    {
        $configuredByFunil = $this->repository->all()->keyBy('funil');

        return [
            'data' => collect(PipelineFunilCatalog::all())
                ->map(fn (string $titulo, int $funil) => $this->formatPipelineSlaFunil(
                    $configuredByFunil->get($funil),
                    $funil
                ))
                ->values()
                ->all(),
        ];
    }
}
