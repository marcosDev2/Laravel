<?php

namespace App\Actions\Lancamento\Validators;

use App\Actions\Lancamento\DTOs\ConsumoLancamentoData;
use App\Enums\LancamentoStatus;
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

        if (! LancamentoStatus::canAttachFiles((string) $item->lancamento_status)) {
            throw new RuntimeException('So e permitido anexar arquivos para lancamentos com status Lancado, Reprovado ou Pendente em anexo.');
        }

        return $data;
    }
}
