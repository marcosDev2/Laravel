<?php

namespace App\Actions\Lancamento\Validators;

use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ValidarConsumoLancamentoPadraoAction
{
    public function execute(ConsumoLancamentoData $data): ConsumoLancamentoData
    {
        $item = DB::table('lancamento.lancamento_item')
            ->select(['uuid', 'lancamento_status'])
            ->where('uuid', $data->lancamentoItemUuid)
            ->first();

        if ($item === null) {
            throw new RuntimeException('O lancamento informado nao existe.');
        }

        $hasOperacao = DB::table('lancamento.operacoes')
            ->where('lancamento_item_uuid', $data->lancamentoItemUuid)
            ->exists();

        if (in_array((string) $item->lancamento_status, ['A', 'C'], true) || $hasOperacao) {
            throw new RuntimeException('Esse lancamento ja foi consumido.');
        }

        return $data;
    }
}
