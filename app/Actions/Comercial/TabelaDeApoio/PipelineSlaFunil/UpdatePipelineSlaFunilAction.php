<?php

namespace App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil;

use App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil\Concerns\FormatsPipelineSlaFunil;
use App\Repositories\Comercial\PipelineSlaFunilRepository;
use Illuminate\Support\Facades\DB;

class UpdatePipelineSlaFunilAction
{
    use FormatsPipelineSlaFunil;

    public function __construct(private readonly PipelineSlaFunilRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $pipelineSlaFunil = $this->repository->findByUuidOrFail($uuid);

        $pipelineSlaFunil = DB::transaction(fn () => $this->repository->update($pipelineSlaFunil, [
            'dias' => (int) $data['dias'],
        ]));

        return [
            'data' => $this->formatPipelineSlaFunil($pipelineSlaFunil, (int) $pipelineSlaFunil->funil),
        ];
    }
}
