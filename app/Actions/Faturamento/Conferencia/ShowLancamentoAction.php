<?php

namespace App\Actions\Faturamento\Conferencia;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ShowLancamentoAction
{
    public function execute(string $uuid): array
    {
        $base = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->leftJoin('comercial.produto_servicos as ps', 'ps.uuid', '=', 'l.produto_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->join('crm.pessoa as beneficiario', 'beneficiario.uuid', '=', 'emp.pessoa_uuid')
            ->leftJoin('crm.transportadora as transp', 'transp.pessoa_uuid', '=', 'li.transportadora_uuid')
            ->leftJoin('crm.pessoa as transportadora', 'transportadora.uuid', '=', 'transp.pessoa_uuid')
            ->where('li.uuid', $uuid)
            ->select([
                'li.uuid',
                'li.valor',
                'li.data',
                'li.peso_chegada',
                'li.lancamento_status',
                'li.lancamento_beneficiario_status',
                'li.conferido',
                'li.cnpj_cpf_beneficiario',
                'li.empresa_uuid',
                'li.transportadora_uuid',
                'li.tipo_documento_uuid',
                'li.motivo_reprovacao_uuid',
                'li.faturado_transportadora',
                'li.fatura_transportadora_uuid',
                'li.valor_taxa_posto_transp',
                'li.valor_taxa_transportadora',
                'l.numero_doc',
                'l.produto_uuid',
                'ps.nome as produto_nome',
                'beneficiario.uuid as beneficiario_uuid',
                'transportadora.nome as razao_social_transportadora',
                'transportadora.cpf_cnpj as cpf_cnpj_transportadora',
            ])
            ->selectSub(function ($query) {
                $query->from('lancamento.operacoes as op')
                    ->selectRaw('1')
                    ->whereColumn('op.lancamento_item_uuid', 'li.uuid')
                    ->whereNotNull('op.fatura_uuid')
                    ->limit(1);
            }, 'faturado')
            ->first();

        if (! $base) {
            abort(404, 'Lancamento nao encontrado.');
        }

        $docs = [];
        if ($base->numero_doc) {
            $docs = DB::table('lancamento.lancamento_anexos')
                ->where('parcelamento_serial', $base->numero_doc)
                ->orderBy('created_at')
                ->pluck('anexo')
                ->filter()
                ->values()
                ->all();
        }

        return [
            'data' => [
                'uuid' => $base->uuid,
                'valor' => $this->formatMoney($base->valor),
                'data' => $this->formatDateTime($base->data),
                'peso_chegada' => $this->formatNumberNullable($base->peso_chegada, 3),
                'numero_doc' => $base->numero_doc,
                'produto_uuid' => $base->produto_uuid,
                'produto_nome' => $base->produto_nome,
                'lancamento_status' => $base->lancamento_status,
                'lancamento_beneficiario_status' => $base->lancamento_beneficiario_status,
                'conferido' => (bool) $base->conferido,
                'cnpj_cpf_beneficiario' => $base->cnpj_cpf_beneficiario,
                'empresa_uuid' => $base->empresa_uuid,
                'beneficiario_uuid' => $base->beneficiario_uuid,
                'transportadora_uuid' => $base->transportadora_uuid,
                'razao_social_transportadora' => $base->razao_social_transportadora,
                'cpf_cnpj_transportadora' => $base->cpf_cnpj_transportadora,
                'tipo_documento_uuid' => $base->tipo_documento_uuid,
                'motivo_reprovacao_uuid' => $base->motivo_reprovacao_uuid,
                'faturado_transportadora' => (bool) $base->faturado_transportadora,
                'faturado' => (bool) $base->faturado,
                'fatura_transportadora_uuid' => $base->fatura_transportadora_uuid,
                'valor_taxa_posto_transp' => $this->formatMoneyNullable($base->valor_taxa_posto_transp),
                'valor_taxa_transportadora' => $this->formatMoneyNullable($base->valor_taxa_transportadora),
                'docs' => $docs,
            ],
        ];
    }

    private function formatMoney($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function formatMoneyNullable($value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $this->formatMoney($value);
    }

    private function formatNumberNullable($value, int $decimals): ?string
    {
        if ($value === null) {
            return null;
        }

        return number_format((float) $value, $decimals, '.', '');
    }

    private function formatDateTime($date): string
    {
        return Carbon::parse($date)->toDateTimeString();
    }
}
