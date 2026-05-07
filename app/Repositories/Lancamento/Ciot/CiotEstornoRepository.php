<?php

namespace App\Repositories\Lancamento\Ciot;

use Illuminate\Support\Facades\DB;

class CiotEstornoRepository
{
    public function findOperacaoByUuidForPosto(string $operacaoUuid, string $postoPessoaUuid): ?object
    {
        return DB::table('lancamento.operacoes as op')
            ->join('lancamento.lancamento_item as li', 'li.uuid', '=', 'op.lancamento_item_uuid')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->join('crm.pessoa as posto', 'posto.uuid', '=', 'emp.pessoa_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->join('comercial.produto_servicos as ps', 'ps.uuid', '=', 'l.produto_uuid')
            ->leftJoin('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('lancamento.lancamento_detalhado_beneficiario as beneficiario', 'beneficiario.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('lancamento.lancamento_detalhado_motorista as motorista', 'motorista.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('lancamento.lancamento_detalhado_proprietario as proprietario', 'proprietario.lancamento_uuid', '=', 'l.uuid')
            ->where('op.uuid', $operacaoUuid)
            ->where('emp.pessoa_uuid', $postoPessoaUuid)
            ->whereRaw("upper(coalesce(ps.codigo, '')) = 'CIOT'")
            ->select([
                'op.uuid as operacao_uuid',
                'op.valor_utilizado',
                'op.valor_taxa_beneficiario',
                'op.data_utilizacao',
                'op.faturado',
                'op.fatura_uuid',
                'op.created_at as operacao_created_at',
                'li.uuid as lancamento_item_uuid',
                'li.lancamento_uuid',
                'li.valor as lancamento_valor',
                'li.saldo_residual',
                'li.peso_chegada',
                'li.valor_taxa_transportadora',
                'li.lancamento_status',
                'li.lancamento_beneficiario_status',
                'li.faturado_transportadora',
                'li.fatura_transportadora_uuid',
                'li.conferido',
                'li.data_aprovacao',
                'li.transportadora_uuid',
                'li.cnpj_cpf_beneficiario',
                'l.numero_doc',
                'ps.codigo as produto_codigo',
                'td.nome as tipo_documento_nome',
                'td.sigla as tipo_documento_sigla',
                'posto.uuid as posto_pessoa_uuid',
                'posto.nome as posto_nome',
            ])
            ->selectRaw("CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.celular ELSE integracao.payload_entrada_json #>> '{contratado,celular}' END as telefone_beneficiado")
            ->selectRaw("CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.nome ELSE proprietario.nome END as nome_beneficiado")
            ->selectRaw("CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.cpf ELSE proprietario.cpf_cnpj END as cpf_cnpj_beneficiado")
            ->selectRaw("coalesce(beneficiario.tipo_beneficiario, 'M') as tipo_beneficiario")
            ->first();
    }

    public function deleteOperacaoByUuid(string $operacaoUuid): void
    {
        DB::table('lancamento.operacoes')
            ->where('uuid', $operacaoUuid)
            ->delete();
    }

    public function remainingValorPagoByLancamentoItemUuid(string $lancamentoItemUuid): float
    {
        $value = DB::table('lancamento.operacoes')
            ->where('lancamento_item_uuid', $lancamentoItemUuid)
            ->sum('valor_utilizado');

        return (float) $value;
    }
}
