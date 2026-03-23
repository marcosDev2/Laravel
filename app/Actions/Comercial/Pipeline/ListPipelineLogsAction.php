<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Repositories\Comercial\PipelineRepository;

class ListPipelineLogsAction
{
    use FormatsPipeline;

    public function __construct(private readonly PipelineRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $pipeline = $this->repository->findByUuidOrFail($uuid);
        $pipeline->load('logs.usuario');

        return [
            'data' => $this->formatLogs($pipeline->logs),
        ];
    }
}
