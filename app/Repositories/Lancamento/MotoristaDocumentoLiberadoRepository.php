<?php

namespace App\Repositories\Lancamento;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MotoristaDocumentoLiberadoRepository
{
    public function listDisponiveis(string $pessoaUuid, ?string $cpf): Collection
    {
        $query = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('lancamento.lancamento_detalhado_motorista as ldm', 'ldm.lancamento_uuid', '=', 'l.uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->select([
                'l.uuid as lancamento_uuid',
                'li.uuid as lancamento_item_uuid',
                'l.numero_doc as cte',
                'li.valor',
                'td.nome as tipo_documento_nome',
                'td.sigla as tipo_documento_sigla',
            ])
            ->where('li.liberado', true)
            ->whereDate('li.data', '<=', today()->toDateString())
            ->where('li.lancamento_status', '<>', 'C')
            // A ausencia de operacao e o melhor indicativo atual de que o documento ainda nao foi consumido.
            ->whereNotExists(function ($subquery): void {
                $subquery->selectRaw('1')
                    ->from('lancamento.operacoes as op')
                    ->whereColumn('op.lancamento_item_uuid', 'li.uuid');
            })
            ->where(function ($subquery) use ($pessoaUuid, $cpf): void {
                $subquery->where('ldm.motorista_pessoa_uuid', $pessoaUuid);

                if ($cpf !== null && $cpf !== '') {
                    $subquery->orWhereRaw(
                        "regexp_replace(coalesce(ldm.cpf, ''), '\\D', '', 'g') = ?",
                        [$cpf]
                    );
                }
            })
            ->orderBy('li.data')
            ->orderBy('l.numero_doc')
            ->orderBy('li.uuid');

        return $query->get();
    }
}
