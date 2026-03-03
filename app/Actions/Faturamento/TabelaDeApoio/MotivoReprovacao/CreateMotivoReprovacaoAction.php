<?php

namespace App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Faturamento\MotivoReprovacaoRepository;

class CreateMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $motivo = $this->repository->create($data);

        return ['data' => $motivo];
    }
}
