<?php

namespace App\Actions\Faturamento\Conferencia;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ListConferenciaAction
{
    public function execute(array $filters = []): array
    {
        $dataInicial = $filters['data_inicial'] ?? null;
        $dataFinal = $filters['data_final'] ?? null;

        $query = DB::table('faturamento.lancamento as l')
            ->join('faturamento.lancamento_item as li', 'li.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('faturamento.produto_servicos as ps', 'ps.uuid', '=', 'li.produto_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'l.tipo_documento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'l.empresa_uuid')
            ->join('crm.pessoa as posto', 'posto.uuid', '=', 'emp.pessoa_uuid')
            ->leftJoin('crm.empresa as transp', 'transp.uuid', '=', 'l.transportadora_uuid')
            ->leftJoin('crm.pessoa as transportadora', 'transportadora.uuid', '=', 'transp.pessoa_uuid')
            ->select([
                'l.uuid as lancamento_uuid',
                'l.valor',
                'l.data',
                'l.lancamento_status',
                'l.conferido',
                'li.numero_doc',
                'ps.nome as produto_nome',
                'td.uuid as tipo_documento_uuid',
                'td.nome as tipo_documento_nome',
                'td.sigla as tipo_documento_sigla',
                'emp.uuid as empresa_uuid',
                'posto.nome as razao_social_posto',
                'posto.cpf_cnpj as cnpj_posto',
                'transp.uuid as transportadora_uuid',
                'transportadora.nome as razao_social_transportadora',
                'transportadora.cpf_cnpj as cnpj_transportadora',
            ]);

        if ($dataInicial) {
            $query->whereDate('l.data', '>=', $dataInicial);
        }

        if ($dataFinal) {
            $query->whereDate('l.data', '<=', $dataFinal);
        }

        $rows = $query->orderBy('posto.nome')->orderBy('transportadora.nome')->get();

        $postos = [];
        $totalValor = 0.0;
        $totalAprovado = 0.0;
        $totalReprovado = 0.0;
        $minDate = null;
        $maxDate = null;

        foreach ($rows as $row) {
            $postoKey = (string) $row->empresa_uuid;
            $transportadoraKey = (string) $row->transportadora_uuid;

            $valor = (float) $row->valor;
            $totalValor += $valor;
            if ($row->lancamento_status === 'A') {
                $totalAprovado += $valor;
            }
            if ($row->lancamento_status === 'R') {
                $totalReprovado += $valor;
            }

            $minDate = $minDate ? min($minDate, $row->data) : $row->data;
            $maxDate = $maxDate ? max($maxDate, $row->data) : $row->data;

            if (!isset($postos[$postoKey])) {
                $postos[$postoKey] = [
                    'empresa_uuid' => $row->empresa_uuid,
                    'razao_social_posto' => $row->razao_social_posto,
                    'cnpj_posto' => $row->cnpj_posto,
                    'transportadoras' => [],
                    'totais_posto' => [
                        'total_valor_pag_posto' => '0.00',
                        'total_valor_aprovado_posto' => '0.00',
                        'total_valor_reprovado_posto' => '0.00',
                    ],
                ];
            }

            if (!isset($postos[$postoKey]['transportadoras'][$transportadoraKey])) {
                $postos[$postoKey]['transportadoras'][$transportadoraKey] = [
                    'transportadora_uuid' => $row->transportadora_uuid,
                    'razao_social_transportadora' => $row->razao_social_transportadora,
                    'cnpj_transportadora' => $row->cnpj_transportadora,
                    'totais' => [
                        'total_valor_transportadora' => '0.00',
                        'total_valor_aprovado_transportadora' => '0.00',
                        'total_valor_reprovado_transportadora' => '0.00',
                    ],
                    'lancamentos' => [],
                ];
            }

            $produtoNome = strtoupper((string) $row->produto_nome);
            $tipoSigla = strtoupper((string) $row->tipo_documento_sigla);
            $isSaldo = $tipoSigla === 'SD';
            $isAdiantamento = str_starts_with($tipoSigla, 'AD');
            $needsConferir = false;

            if ($produtoNome === 'DOCUMENTO DE FRETE') {
                $needsConferir = $isSaldo || $isAdiantamento;
            } elseif (in_array($produtoNome, ['CIOT', 'FRETE DIGITAL'], true)) {
                $needsConferir = $isSaldo;
            }

            if (! $needsConferir) {
                continue;
            }

            $lancamentoPayload = [
                'lancamento_uuid' => $row->lancamento_uuid,
                'numero_doc' => $row->numero_doc,
                'valor' => $this->formatMoney($row->valor),
                'data' => $this->formatDateTime($row->data),
                'lancamento_status' => $row->lancamento_status,
                'conferido' => (bool) $row->conferido,
                'tipo_documento' => [
                    'tipo_documento_uuid' => $row->tipo_documento_uuid,
                    'nome' => $row->tipo_documento_nome,
                    'sigla' => $row->tipo_documento_sigla,
                ],
                'flags_ui' => [
                    'alterar' => true,
                    'conferir' => $needsConferir && ! (bool) $row->conferido,
                ],
            ];

            $postos[$postoKey]['transportadoras'][$transportadoraKey]['lancamentos'][] = $lancamentoPayload;

            $postos[$postoKey]['totais_posto']['total_valor_pag_posto'] = $this->formatMoney(
                (float) $postos[$postoKey]['totais_posto']['total_valor_pag_posto'] + $valor
            );
            $postos[$postoKey]['totais_posto']['total_valor_aprovado_posto'] = $this->formatMoney(
                (float) $postos[$postoKey]['totais_posto']['total_valor_aprovado_posto'] + ($row->lancamento_status === 'A' ? $valor : 0)
            );
            $postos[$postoKey]['totais_posto']['total_valor_reprovado_posto'] = $this->formatMoney(
                (float) $postos[$postoKey]['totais_posto']['total_valor_reprovado_posto'] + ($row->lancamento_status === 'R' ? $valor : 0)
            );

            $transportadoraRef = &$postos[$postoKey]['transportadoras'][$transportadoraKey]['totais'];
            $transportadoraRef['total_valor_transportadora'] = $this->formatMoney(
                (float) $transportadoraRef['total_valor_transportadora'] + $valor
            );
            $transportadoraRef['total_valor_aprovado_transportadora'] = $this->formatMoney(
                (float) $transportadoraRef['total_valor_aprovado_transportadora'] + ($row->lancamento_status === 'A' ? $valor : 0)
            );
            $transportadoraRef['total_valor_reprovado_transportadora'] = $this->formatMoney(
                (float) $transportadoraRef['total_valor_reprovado_transportadora'] + ($row->lancamento_status === 'R' ? $valor : 0)
            );
            unset($transportadoraRef);
        }

        $data = array_values(array_map(function (array $posto) {
            $posto['transportadoras'] = array_values($posto['transportadoras']);
            return $posto;
        }, $postos));

        $dataInicial = $dataInicial ?? $minDate;
        $dataFinal = $dataFinal ?? $maxDate;

        return [
            'data' => $data,
            'resumo_periodo' => [
                'data_inicial' => $dataInicial,
                'data_final' => $dataFinal,
                'total_valor_documentos' => $this->formatMoney($totalValor),
                'total_valor_documentos_aprovados' => $this->formatMoney($totalAprovado),
                'total_valor_documentos_reprovados' => $this->formatMoney($totalReprovado),
            ],
        ];
    }

    private function formatMoney($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function formatDateTime($date): string
    {
        return Carbon::parse($date)->toDateTimeString();
    }
}
