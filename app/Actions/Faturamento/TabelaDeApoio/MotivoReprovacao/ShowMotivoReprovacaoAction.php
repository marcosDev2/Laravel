<?php

namespace App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Faturamento\MotivoReprovacaoRepository;

class ShowMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        $motivo = $this->repository->findByUuidOrFail($uuid);

        return ['data' => $motivo];
    }
}
