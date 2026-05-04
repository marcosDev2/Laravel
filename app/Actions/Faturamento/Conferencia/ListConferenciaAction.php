<?php

namespace App\Actions\Faturamento\Conferencia;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ListConferenciaAction
{
    public function execute(array $filters = []): array
    {
        $dataInicial = $filters['data_inicial'] ?? null;
        $dataFinal = $filters['data_final'] ?? null;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, (int) ($filters['per_page'] ?? 15));

        $query = $this->baseQuery($filters);

        $total = (clone $query)->count();
        $rows = (clone $query)
            ->orderBy('beneficiario.nome')
            ->orderBy('transportadora.nome')
            ->forPage($page, $perPage)
            ->get();

        $totalsRow = (clone $query)
            ->select([])
            ->selectRaw('COALESCE(SUM(li.valor), 0) as total_valor')
            ->selectRaw('COALESCE(SUM(CASE WHEN li.lancamento_status = \'A\' THEN li.valor ELSE 0 END), 0) as total_aprovado')
            ->selectRaw('COALESCE(SUM(CASE WHEN li.lancamento_status = \'R\' THEN li.valor ELSE 0 END), 0) as total_reprovado')
            ->selectRaw('MIN(li.data) as min_data')
            ->selectRaw('MAX(li.data) as max_data')
            ->first();

        $beneficiarios = [];
        $totalValor = (float) ($totalsRow->total_valor ?? 0);
        $totalAprovado = (float) ($totalsRow->total_aprovado ?? 0);
        $totalReprovado = (float) ($totalsRow->total_reprovado ?? 0);
        $minDate = $totalsRow->min_data ?? null;
        $maxDate = $totalsRow->max_data ?? null;

        foreach ($rows as $row) {
            $beneficiarioKey = (string) $row->beneficiario_uuid;
            $transportadoraKey = (string) $row->transportadora_uuid;

            $valor = (float) $row->valor;
            if (! isset($beneficiarios[$beneficiarioKey])) {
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

            if (! isset($beneficiarios[$beneficiarioKey]['transportadoras'][$transportadoraKey])) {
                $beneficiarios[$beneficiarioKey]['transportadoras'][$transportadoraKey] = [
                    'transportadora_uuid' => $row->transportadora_uuid,
                    'razao_social_transportadora' => $row->razao_social_transportadora,
                    'cpf_cnpj_transportadora' => $row->cpf_cnpj_transportadora,
                    'totais' => [
                        'total_valor_transportadora' => '0.00',
                        'total_valor_aprovado_transportadora' => '0.00',
                        'total_valor_reprovado_transportadora' => '0.00',
                    ],
                    'lancamentos' => [],
                ];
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
                    'conferir' => ! (bool) $row->conferido,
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

        $paginator = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return [
            'data' => $data,
            'resumo_periodo' => [
                'data_inicial' => $dataInicial,
                'data_final' => $dataFinal,
                'total_valor_documentos' => $this->formatMoney($totalValor),
                'total_valor_documentos_aprovados' => $this->formatMoney($totalAprovado),
                'total_valor_documentos_reprovados' => $this->formatMoney($totalReprovado),
            ],
            'meta' => $this->meta($paginator),
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];
    }

    private function baseQuery(array $filters)
    {
        $dataInicial = $filters['data_inicial'] ?? null;
        $dataFinal = $filters['data_final'] ?? null;
        $beneficiarioUuid = $filters['beneficiario_uuid'] ?? null;
        $transportadoraUuid = $filters['transportadora_uuid'] ?? null;
        $produto = $filters['produto'] ?? null;
        $documento = $filters['documento'] ?? null;
        $tipoDocumento = $filters['tipo_documento'] ?? null;
        $status = $filters['status'] ?? null;

        $query = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->leftJoin('comercial.produto_servicos as ps', 'ps.uuid', '=', 'l.produto_uuid')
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
                'transportadora.cpf_cnpj as cpf_cnpj_transportadora',
            ])
            ->selectSub(function ($query) {
                $query->from('lancamento.operacoes as op')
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
            }, 'tem_anotacao')
            ->where(function ($outer) {
                $outer->where(function ($inner) {
                    $inner->whereRaw("upper(ps.codigo) = 'FRETE'")
                        ->where(function ($tipo) {
                            $tipo->whereRaw("upper(td.sigla) = 'SD'")
                                ->orWhereRaw("upper(td.sigla) like 'AD%'");
                        });
                })->orWhere(function ($inner) {
                    $inner->whereIn(DB::raw('upper(ps.codigo)'), ['CIOT', 'FRETE_DIGITAL'])
                        ->whereRaw("upper(td.sigla) = 'SD'");
                });
            });

        if ($dataInicial) {
            $query->whereDate('li.data', '>=', $dataInicial);
        }

        if ($dataFinal) {
            $query->whereDate('li.data', '<=', $dataFinal);
        }

        if ($beneficiarioUuid) {
            $query->where('beneficiario.uuid', $beneficiarioUuid);
        }

        if ($transportadoraUuid) {
            $query->where('li.transportadora_uuid', $transportadoraUuid);
        }

        if ($documento) {
            $query->where('l.numero_doc', 'ilike', '%'.$documento.'%');
        }

        if ($produto) {
            if (Str::isUuid($produto)) {
                $query->where('l.produto_uuid', $produto);
            } else {
                $query->where('ps.nome', 'ilike', '%'.$produto.'%');
            }
        }

        if ($tipoDocumento) {
            if (Str::isUuid($tipoDocumento)) {
                $query->where('td.uuid', $tipoDocumento);
            } else {
                $query->where(function ($inner) use ($tipoDocumento) {
                    $inner->where('td.nome', 'ilike', '%'.$tipoDocumento.'%')
                        ->orWhereRaw('upper(td.sigla) = upper(?)', [$tipoDocumento]);
                });
            }
        }

        if (is_array($status)) {
            $query->whereIn('li.lancamento_status', $status);
        } elseif (is_string($status) && $status !== '') {
            $query->where('li.lancamento_status', $status);
        }

        return $query;
    }

    private function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'path' => $paginator->path(),
            'per_page' => $paginator->perPage(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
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
