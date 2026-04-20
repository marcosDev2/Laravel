<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Repositories\Comercial\PipelineRepository;

class ListPipelineContratoParticipantesAction
{
    use FormatsPipeline;

    public function __construct(private readonly PipelineRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $pipeline = $this->repository->findByUuidWithDetailsOrFail($uuid);

        return [
            'data' => [
                'pipeline_uuid' => $pipeline->uuid,
                'participantes' => $this->formatPipelineContratoParticipantes($pipeline),
            ],
        ];
    }
}
