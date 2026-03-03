<?php

namespace App\Actions\Faturamento\Conferencia;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ShowLancamentoAction
{
    public function execute(string $uuid): array
    {
        $rows = DB::table('faturamento.lancamento as l')
            ->leftJoin('faturamento.lancamento_item as li', 'li.lancamento_uuid', '=', 'l.uuid')
            ->where('l.uuid', $uuid)
            ->select([
                'l.uuid',
                'l.valor',
                'l.data',
                'l.lancamento_status',
                'l.lancamento_beneficiario_status',
                'l.conferido',
                'l.cnpj_cpf_beneficiario',
                'l.empresa_uuid',
                'l.transportadora_uuid',
                'l.tipo_documento_uuid',
                'l.motivo_reprovacao_uuid',
                'l.faturado_transportadora',
                'l.fatura_transportadora_uuid',
                'l.valor_taxa_posto_transp',
                'l.valor_taxa_transportadora',
                'li.uuid as item_uuid',
                'li.numero_doc',
                'li.produto_uuid',
            ])
            ->orderBy('li.created_at')
            ->get();

        if ($rows->isEmpty()) {
            abort(404, 'Lancamento nao encontrado.');
        }

        $base = $rows->first();

        $items = [];
        $numeroDocs = [];

        foreach ($rows as $row) {
            if (! $row->item_uuid) {
                continue;
            }

            $items[] = [
                'uuid' => $row->item_uuid,
                'numero_doc' => $row->numero_doc,
                'produto_uuid' => $row->produto_uuid,
            ];

            if ($row->numero_doc) {
                $numeroDocs[] = $row->numero_doc;
            }
        }

        $numeroDocs = array_values(array_unique($numeroDocs));
        $numeroDoc = $numeroDocs[0] ?? null;

        $docs = [];
        if (count($numeroDocs) > 0) {
            $docs = DB::table('controladoria.financeiro_fatura_anexos')
                ->whereIn('documento', $numeroDocs)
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
                'data' => $this->formatDate($base->data),
                'numero_doc' => $numeroDoc,
                'lancamento_status' => $base->lancamento_status,
                'lancamento_beneficiario_status' => $base->lancamento_beneficiario_status,
                'conferido' => (bool) $base->conferido,
                'cnpj_cpf_beneficiario' => $base->cnpj_cpf_beneficiario,
                'empresa_uuid' => $base->empresa_uuid,
                'transportadora_uuid' => $base->transportadora_uuid,
                'tipo_documento_uuid' => $base->tipo_documento_uuid,
                'motivo_reprovacao_uuid' => $base->motivo_reprovacao_uuid,
                'faturado_transportadora' => (bool) $base->faturado_transportadora,
                'fatura_transportadora_uuid' => $base->fatura_transportadora_uuid,
                'valor_taxa_posto_transp' => $this->formatMoneyNullable($base->valor_taxa_posto_transp),
                'valor_taxa_transportadora' => $this->formatMoneyNullable($base->valor_taxa_transportadora),
                'itens' => $items,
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

    private function formatDate($date): string
    {
        return Carbon::parse($date)->toDateString();
    }
}
