<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Repositories\Faturamento\ConferenciaAnotacaoRepository;

class DeleteConferenciaAnotacaoAction
{
    public function __construct(private readonly ConferenciaAnotacaoRepository $repository)
    {
    }

    public function execute(string $lancamentoItemUuid, string $anotacaoUuid): void
    {
        try {
            $anotacao = $this->repository->findForLancamentoItemOrFail($lancamentoItemUuid, $anotacaoUuid);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            abort(404, 'Anotacao nao encontrada.');
        }

        $this->repository->delete($anotacao);
    }
}
