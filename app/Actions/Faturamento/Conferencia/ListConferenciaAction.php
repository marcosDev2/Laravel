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

        $query = DB::table('faturamento.lancamento_item as li')
            ->join('faturamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->leftJoin('faturamento.produto_servicos as ps', 'ps.uuid', '=', 'l.produto_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->join('crm.pessoa as beneficiario', 'beneficiario.uuid', '=', 'emp.pessoa_uuid')
            ->leftJoin('crm.transportadora as transp', 'transp.pessoa_uuid', '=', 'li.transportadora_uuid')
            ->leftJoin('crm.pessoa as transportadora', 'transportadora.uuid', '=', 'transp.pessoa_uuid')
            ->select([
                'li.uuid as lancamento_uuid',
                'li.valor',
                'li.data',
                'li.peso_chegada',
                'li.lancamento_status',
                'li.conferido',
                'li.faturado_transportadora',
                'l.numero_doc',
                'l.produto_uuid',
                'ps.nome as produto_nome',
                'td.uuid as tipo_documento_uuid',
                'td.nome as tipo_documento_nome',
                'td.sigla as tipo_documento_sigla',
                'beneficiario.uuid as beneficiario_uuid',
                'beneficiario.nome as razao_social_beneficiario',
                'beneficiario.cpf_cnpj as cnpj_beneficiario',
                'li.transportadora_uuid as transportadora_uuid',
                'transportadora.nome as razao_social_transportadora',
                'transportadora.cpf_cnpj as cnpj_transportadora',
            ])
            ->selectSub(function ($query) {
                $query->from('faturamento.operacoes as op')
                    ->selectRaw('1')
                    ->whereColumn('op.lancamento_item_uuid', 'li.uuid')
                    ->whereNotNull('op.fatura_uuid')
                    ->limit(1);
            }, 'faturado')
            ->selectSub(function ($query) {
                $query->from('faturamento.conferencia_anotacoes as ca')
                    ->selectRaw('1')
                    ->whereColumn('ca.lancamento_item_uuid', 'li.uuid')
                    ->limit(1);
            }, 'tem_anotacao');

        if ($dataInicial) {
            $query->whereDate('li.data', '>=', $dataInicial);
        }

        if ($dataFinal) {
            $query->whereDate('li.data', '<=', $dataFinal);
        }

        $rows = $query->orderBy('beneficiario.nome')->orderBy('transportadora.nome')->get();

        $beneficiarios = [];
        $totalValor = 0.0;
        $totalAprovado = 0.0;
        $totalReprovado = 0.0;
        $minDate = null;
        $maxDate = null;

        foreach ($rows as $row) {
            $beneficiarioKey = (string) $row->beneficiario_uuid;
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

            if (!isset($beneficiarios[$beneficiarioKey])) {
                $beneficiarios[$beneficiarioKey] = [
                    'beneficiario_uuid' => $row->beneficiario_uuid,
                    'razao_social_beneficiario' => $row->razao_social_beneficiario,
                    'cnpj_beneficiario' => $row->cnpj_beneficiario,
                    'transportadoras' => [],
                    'totais_beneficiario' => [
                        'total_valor_pag_beneficiario' => '0.00',
                        'total_valor_aprovado_beneficiario' => '0.00',
                        'total_valor_reprovado_beneficiario' => '0.00',
                    ],
                ];
            }

            if (!isset($beneficiarios[$beneficiarioKey]['transportadoras'][$transportadoraKey])) {
                $beneficiarios[$beneficiarioKey]['transportadoras'][$transportadoraKey] = [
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

            if (!$needsConferir) {
                continue;
            }

            $lancamentoPayload = [
                'lancamento_uuid' => $row->lancamento_uuid,
                'numero_doc' => $row->numero_doc,
                'valor' => $this->formatMoney($row->valor),
                'data' => $this->formatDateTime($row->data),
                'peso_chegada' => $this->formatNumberNullable($row->peso_chegada, 3),
                'lancamento_status' => $row->lancamento_status,
                'conferido' => (bool) $row->conferido,
                'faturado_transportadora' => (bool) $row->faturado_transportadora,
                'faturado' => (bool) $row->faturado,
                'produto_uuid' => $row->produto_uuid,
                'produto_nome' => $row->produto_nome,
                'tipo_documento' => [
                    'tipo_documento_uuid' => $row->tipo_documento_uuid,
                    'nome' => $row->tipo_documento_nome,
                    'sigla' => $row->tipo_documento_sigla,
                ],
                'flags_ui' => [
                    'alterar' => true,
                    'conferir' => $needsConferir && !(bool) $row->conferido,
                    'tem_anotacao' => (bool) $row->tem_anotacao,
                ],
            ];

            $beneficiarios[$beneficiarioKey]['transportadoras'][$transportadoraKey]['lancamentos'][] = $lancamentoPayload;

            $beneficiarios[$beneficiarioKey]['totais_beneficiario']['total_valor_pag_beneficiario'] = $this->formatMoney(
                (float) $beneficiarios[$beneficiarioKey]['totais_beneficiario']['total_valor_pag_beneficiario'] + $valor
            );
            $beneficiarios[$beneficiarioKey]['totais_beneficiario']['total_valor_aprovado_beneficiario'] = $this->formatMoney(
                (float) $beneficiarios[$beneficiarioKey]['totais_beneficiario']['total_valor_aprovado_beneficiario'] + ($row->lancamento_status === 'A' ? $valor : 0)
            );
            $beneficiarios[$beneficiarioKey]['totais_beneficiario']['total_valor_reprovado_beneficiario'] = $this->formatMoney(
                (float) $beneficiarios[$beneficiarioKey]['totais_beneficiario']['total_valor_reprovado_beneficiario'] + ($row->lancamento_status === 'R' ? $valor : 0)
            );

            $transportadoraRef = &$beneficiarios[$beneficiarioKey]['transportadoras'][$transportadoraKey]['totais'];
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

        $data = array_values(array_map(function (array $beneficiario) {
            $beneficiario['transportadoras'] = array_values($beneficiario['transportadoras']);
            return $beneficiario;
        }, $beneficiarios));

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
