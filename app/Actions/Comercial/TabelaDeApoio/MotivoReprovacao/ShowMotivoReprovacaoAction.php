<?php

namespace App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Comercial\MotivoReprovacaoRepository;

class ShowMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
