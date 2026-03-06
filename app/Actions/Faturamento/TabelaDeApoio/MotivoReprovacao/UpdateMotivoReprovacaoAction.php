<?php

namespace App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao;

use App\Repositories\Faturamento\MotivoReprovacaoRepository;

class UpdateMotivoReprovacaoAction
{
    public function __construct(private readonly MotivoReprovacaoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $motivo = $this->repository->findByUuidOrFail($uuid);
        $this->repository->update($motivo, $data);

        return ['data' => $motivo->fresh()];
    }
}
