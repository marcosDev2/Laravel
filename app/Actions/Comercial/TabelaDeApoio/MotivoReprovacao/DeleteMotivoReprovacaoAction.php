<?php

namespace App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Comercial\MotivoReprovacaoRepository;

class DeleteMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $motivoReprovacao = $this->repository->findByUuidOrFail($uuid);
        $this->repository->delete($motivoReprovacao);
    }
}
