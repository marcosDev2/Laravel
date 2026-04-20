<?php

namespace App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil;

use App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil\Concerns\FormatsPipelineSlaFunil;
use App\Repositories\Comercial\PipelineSlaFunilRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePipelineSlaFunilAction
{
    use FormatsPipelineSlaFunil;

    public function __construct(private readonly PipelineSlaFunilRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $funil = (int) $data['funil'];

        if ($this->repository->existsByFunil($funil)) {
            throw new DomainException('Ja existe um SLA configurado para este funil.');
        }

        $pipelineSlaFunil = DB::transaction(fn () => $this->repository->create([
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'funil' => $funil,
            'dias' => (int) $data['dias'],
        ]));

        return [
            'data' => $this->formatPipelineSlaFunil($pipelineSlaFunil, $funil),
        ];
    }
}
