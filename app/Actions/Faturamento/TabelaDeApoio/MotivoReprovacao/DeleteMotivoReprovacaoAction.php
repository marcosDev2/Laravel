<?php

namespace App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Faturamento\MotivoReprovacaoRepository;

class DeleteMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $motivo = $this->repository->findByUuidOrFail($uuid);
        $this->repository->delete($motivo);
    }
}
