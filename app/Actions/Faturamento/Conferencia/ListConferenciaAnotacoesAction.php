<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Models\Faturamento\Conferencia\ConferenciaAnotacao;
use App\Repositories\Faturamento\ConferenciaAnotacaoRepository;
use Illuminate\Support\Carbon;

class ListConferenciaAnotacoesAction
{
    public function __construct(private readonly ConferenciaAnotacaoRepository $repository)
    {
    }

    public function execute(string $lancamentoItemUuid): array
    {
        $rows = $this->repository->listForLancamentoItem($lancamentoItemUuid);

        return [
            'data' => $rows->map(fn ($row) => $this->format($row))->all(),
        ];
    }

    private function format(ConferenciaAnotacao $row): array
    {
        return [
            'uuid' => $row->uuid,
            'data' => $row->data ? Carbon::parse($row->data)->toDateTimeString() : null,
            'usuario_anotacao' => $row->usuario_anotacao,
            'nome_usuario' => $row->usuario?->nome,
            'anotacao' => $row->anotacao,
        ];
    }
}
