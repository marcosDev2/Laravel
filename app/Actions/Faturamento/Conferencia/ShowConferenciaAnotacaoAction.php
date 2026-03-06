<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Models\Faturamento\Conferencia\ConferenciaAnotacao;
use App\Repositories\Faturamento\ConferenciaAnotacaoRepository;
use Illuminate\Support\Carbon;

class ShowConferenciaAnotacaoAction
{
    public function __construct(private readonly ConferenciaAnotacaoRepository $repository)
    {
    }

    public function execute(string $lancamentoItemUuid, string $anotacaoUuid): array
    {
        try {
            $row = $this->repository->findForLancamentoItemOrFail($lancamentoItemUuid, $anotacaoUuid);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            abort(404, 'Anotacao nao encontrada.');
        }

        return [
            'data' => [
                'uuid' => $row->uuid,
                'data' => $row->data ? Carbon::parse($row->data)->toDateTimeString() : null,
                'usuario_anotacao' => $row->usuario_anotacao,
                'nome_usuario' => $row->usuario?->nome,
                'anotacao' => $row->anotacao,
            ],
        ];
    }
}
