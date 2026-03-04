<?php

namespace App\Repositories\Faturamento;

use App\Models\Faturamento\Conferencia\ConferenciaAnotacao;
use Illuminate\Database\Eloquent\Collection;

class ConferenciaAnotacaoRepository
{
    public function listForLancamentoItem(string $lancamentoItemUuid): Collection
    {
        return ConferenciaAnotacao::query()
            ->where('lancamento_item_uuid', $lancamentoItemUuid)
            ->with('usuario')
            ->orderBy('data')
            ->get();
    }

    public function findForLancamentoItemOrFail(string $lancamentoItemUuid, string $anotacaoUuid): ConferenciaAnotacao
    {
        return ConferenciaAnotacao::query()
            ->where('lancamento_item_uuid', $lancamentoItemUuid)
            ->where('uuid', $anotacaoUuid)
            ->with('usuario')
            ->firstOrFail();
    }

    public function create(array $data): ConferenciaAnotacao
    {
        return ConferenciaAnotacao::create($data);
    }

    public function update(ConferenciaAnotacao $anotacao, array $data): ConferenciaAnotacao
    {
        $anotacao->update($data);

        return $anotacao->refresh()->load('usuario');
    }

    public function delete(ConferenciaAnotacao $anotacao): void
    {
        $anotacao->delete();
    }
}
