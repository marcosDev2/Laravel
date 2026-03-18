<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Repositories\Comercial\PipelineRepository;

class ShowPipelineAnotacaoAction
{
    use FormatsPipeline;

    public function __construct(private readonly PipelineRepository $repository)
    {
    }

    public function execute(string $pipelineUuid, string $anotacaoUuid): array
    {
        $anotacao = $this->repository->findAnotacaoForPipelineOrFail($pipelineUuid, $anotacaoUuid);

        return [
            'data' => $this->formatAnotacao($anotacao),
        ];
    }
}
