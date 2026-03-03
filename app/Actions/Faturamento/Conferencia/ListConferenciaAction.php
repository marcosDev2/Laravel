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
            ->leftJoin('crm.empresa as transp', 'transp.uuid', '=', 'li.transportadora_uuid')
            ->leftJoin('crm.pessoa as transportadora', 'transportadora.uuid', '=', 'transp.pessoa_uuid')
            ->select([
                'li.uuid as lancamento_uuid',
                'li.valor',
                'li.data',
                'li.lancamento_status',
                'li.conferido',
                'l.numero_doc',
                'ps.nome as produto_nome',
                'td.uuid as tipo_documento_uuid',
                'td.nome as tipo_documento_nome',
                'td.sigla as tipo_documento_sigla',
                'beneficiario.uuid as beneficiario_uuid',
                'beneficiario.nome as razao_social_beneficiario',
                'beneficiario.cpf_cnpj as cnpj_beneficiario',
                'transp.uuid as transportadora_uuid',
                'transportadora.nome as razao_social_transportadora',
                'transportadora.cpf_cnpj as cnpj_transportadora',
            ]);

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

    private function formatDateTime($date): string
    {
        return Carbon::parse($date)->toDateTimeString();
    }
}
