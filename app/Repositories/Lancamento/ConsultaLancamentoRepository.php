<?php

namespace App\Repositories\Lancamento;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ConsultaLancamentoRepository
{
    public function summary(array $filters, string $postoPessoaUuid): array
    {
        $query = $this->baseListQuery($filters, $postoPessoaUuid);

        $totals = DB::query()
            ->fromSub(clone $query, 'consulta_lancamentos_resumo')
            ->select([])
            ->selectRaw('COALESCE(COUNT(*), 0) as total_documentos')
            ->selectRaw('COALESCE(SUM(valor), 0) as total_valor_lancado')
            ->first();

        $situacoes = DB::query()
            ->fromSub(clone $query, 'consulta_lancamentos_situacoes')
            ->select([])
            ->selectRaw('lancamento_status as status')
            ->selectRaw('COUNT(*) as total_documentos')
            ->selectRaw('COALESCE(SUM(valor), 0) as total_valor')
            ->groupBy('lancamento_status')
            ->get();

        $produtos = DB::query()
            ->fromSub(clone $query, 'consulta_lancamentos_produtos')
            ->select([])
            ->selectRaw('produto_uuid as produto_uuid')
            ->selectRaw('COALESCE(produto_codigo, \'SEM-CODIGO\') as produto_codigo')
            ->selectRaw('COALESCE(produto_nome, \'Sem produto\') as produto_nome')
            ->selectRaw('COUNT(*) as quantidade_documentos')
            ->selectRaw('COALESCE(SUM(valor), 0) as total_valor')
            ->groupBy('produto_uuid', 'produto_codigo', 'produto_nome')
            ->orderByDesc('quantidade_documentos')
            ->orderBy('produto_nome')
            ->get();

        return [
            'totals' => $totals,
            'situacoes' => $situacoes,
            'produtos' => $produtos,
        ];
    }

    public function paginate(array $filters, string $postoPessoaUuid, int $page, int $perPage): LengthAwarePaginator
    {
        $query = $this->baseListQuery($filters, $postoPessoaUuid);
        $total = DB::query()->fromSub(clone $query, 'consulta_lancamentos')->count();
        $rows = (clone $query)
            ->orderByDesc('data_lancamento')
            ->orderByDesc('lancamento_uuid')
            ->forPage($page, $perPage)
            ->get();

        return new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }

    private function baseQuery(array $filters, string $postoPessoaUuid)
    {
        $query = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->join('crm.pessoa as posto', 'posto.uuid', '=', 'emp.pessoa_uuid')
            ->leftJoin('crm.transportadora as t', 't.pessoa_uuid', '=', 'li.transportadora_uuid')
            ->leftJoin('crm.pessoa as transp', 'transp.uuid', '=', 't.pessoa_uuid')
            ->leftJoin('comercial.produto_servicos as ps', 'ps.uuid', '=', 'l.produto_uuid')
            ->leftJoin('lancamento.lancamento_detalhado_motorista as motorista', 'motorista.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('lancamento.lancamento_detalhado_veiculo as detalhe_veiculo', function ($join): void {
                $join->on('detalhe_veiculo.lancamento_uuid', '=', 'l.uuid')
                    ->where('detalhe_veiculo.veiculo_tipo', '=', 'CAVALO');
            })
            ->leftJoin('lancamento.veiculo as veiculo', 'veiculo.uuid', '=', 'detalhe_veiculo.veiculo_uuid')
            ->select([
                'l.uuid as lancamento_uuid',
                'li.uuid as lancamento_item_uuid',
                'li.valor',
                'li.data as data_lancamento',
                'li.lancamento_status',
                'li.faturado_transportadora',
                'l.numero_doc',
                'ps.nome as produto_nome',
                'ps.codigo as produto_codigo',
                'td.nome as tipo_documento_nome',
                'posto.id as posto_id',
                'posto.uuid as posto_uuid',
                'posto.nome as razao_social_posto',
                'posto.cpf_cnpj as cpf_cnpj_posto',
                't.pessoa_uuid as transportadora_uuid',
                'transp.id as transportadora_id',
                'transp.nome as razao_social_transportadora',
                'transp.cpf_cnpj as cpf_cnpj_transportadora',
            ])
            ->selectRaw('ROW_NUMBER() OVER (ORDER BY li.created_at DESC, li.uuid DESC) as codigo')
            ->where('emp.pessoa_uuid', $postoPessoaUuid);

        if (($filters['disponivel_para_protocolo'] ?? false) === true) {
            $query->whereNotExists(function ($subquery) use ($filters): void {
                $subquery->selectRaw('1')
                    ->from('protocolo.protocolo_lancamento as pl')
                    ->join('protocolo.protocolo as p', 'p.uuid', '=', 'pl.protocolo_uuid')
                    ->whereColumn('pl.lancamento_uuid', 'li.lancamento_uuid')
                    ->where('pl.ativo', true);

                if (! empty($filters['ignorar_protocolo_uuid'])) {
                    $subquery->where('p.uuid', '<>', $filters['ignorar_protocolo_uuid']);
                }
            });
        }

        $produtoCodigos = $this->normalizeProdutoCodigos($filters['produto'] ?? []);

        if ($produtoCodigos !== []) {
            $query->whereIn(DB::raw('upper(ps.codigo)'), $produtoCodigos);
        }

        if (! empty($filters['data_inicial'])) {
            $query->whereDate('li.data', '>=', $filters['data_inicial']);
        }

        if (! empty($filters['data_final'])) {
            $query->whereDate('li.data', '<=', $filters['data_final']);
        }

        if (! empty($filters['empresa_uuid'])) {
            $query->where('li.empresa_uuid', $filters['empresa_uuid']);
        }

        if (! empty($filters['transportadora_uuid'])) {
            $query->where('li.transportadora_uuid', $filters['transportadora_uuid']);
        }

        if (! empty($filters['tipo_documento_uuid'])) {
            $query->where('li.tipo_documento_uuid', $filters['tipo_documento_uuid']);
        }

        if (! empty($filters['numero_doc'])) {
            $query->where('l.numero_doc', 'ilike', '%'.$filters['numero_doc'].'%');
        }

        if (! empty($filters['numero_documento'])) {
            $query->where('l.numero_doc', 'ilike', '%'.$filters['numero_documento'].'%');
        }

        if (! empty($filters['cpf_cnpj_motorista'])) {
            $query->where('motorista.cpf', 'ilike', '%'.$filters['cpf_cnpj_motorista'].'%');
        }

        if (! empty($filters['cpf_cnpj_transportadora'])) {
            $query->where('transp.cpf_cnpj', 'ilike', '%'.$filters['cpf_cnpj_transportadora'].'%');
        }

        if (! empty($filters['placa'])) {
            $query->where(DB::raw('upper(veiculo.placa)'), 'like', '%'.strtoupper((string) $filters['placa']).'%');
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            if ($search !== '') {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('l.numero_doc', 'ilike', '%'.$search.'%')
                        ->orWhere('ps.nome', 'ilike', '%'.$search.'%')
                        ->orWhere('td.nome', 'ilike', '%'.$search.'%');
                });
            }
        }

        if (! empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $query->whereIn('li.lancamento_status', $filters['status']);
            } else {
                $query->where('li.lancamento_status', $filters['status']);
            }
        }

        return $query;
    }

    private function baseListQuery(array $filters, string $postoPessoaUuid)
    {
        $isCiot = "upper(coalesce(ps.codigo, '')) = 'CIOT'";
        $isDigital = "upper(coalesce(ps.codigo, '')) in ('CIOT', 'DFD', 'FRETE_DIGITAL')";
        $isSaldo = $this->isSaldoExpression('td.nome', 'td.sigla');
        $itemUuid = 'li.uuid::text';
        $valorDisponivelItem = $this->valorDisponivelExpression('li.valor', 'op.valor_pago');

        $query = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->join('crm.pessoa as posto', 'posto.uuid', '=', 'emp.pessoa_uuid')
            ->leftJoin('crm.transportadora as t', 't.pessoa_uuid', '=', 'li.transportadora_uuid')
            ->leftJoin('crm.pessoa as transp', 'transp.uuid', '=', 't.pessoa_uuid')
            ->leftJoin('comercial.produto_servicos as ps', 'ps.uuid', '=', 'l.produto_uuid')
            ->leftJoin('lancamento.lancamento_integracao as integracao', 'integracao.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('lancamento.lancamento_detalhado_motorista as motorista', 'motorista.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('lancamento.lancamento_detalhado_proprietario as proprietario', 'proprietario.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('lancamento.lancamento_detalhado_beneficiario as beneficiario', 'beneficiario.lancamento_uuid', '=', 'l.uuid')
            ->leftJoin('lancamento.lancamento_detalhado_veiculo as detalhe_veiculo', function ($join): void {
                $join->on('detalhe_veiculo.lancamento_uuid', '=', 'l.uuid')
                    ->where('detalhe_veiculo.veiculo_tipo', '=', 'CAVALO');
            })
            ->leftJoin('lancamento.veiculo as veiculo', 'veiculo.uuid', '=', 'detalhe_veiculo.veiculo_uuid')
            ->leftJoinSub($this->operacoesSubquery(), 'op', function ($join): void {
                $join->on('op.lancamento_item_uuid', '=', 'li.uuid');
            })
            ->leftJoinSub($this->operacoesPorBeneficiarioSubquery($postoPessoaUuid), 'op_posto', function ($join): void {
                $join->on('op_posto.lancamento_item_uuid', '=', 'li.uuid');
            })
            ->leftJoinSub($this->postoContextoSubquery($postoPessoaUuid), 'consumo_posto', function ($join): void {
                $join->whereRaw('1 = 1');
            })
            ->selectRaw("{$itemUuid} as lancamento_uuid")
            ->selectRaw('l.uuid::text as documento_lancamento_uuid')
            ->selectRaw('li.uuid::text as lancamento_item_uuid')
            ->selectRaw("'item' as uuid_tipo")
            ->selectRaw("CASE WHEN {$isCiot} AND l.numero_unico IS NOT NULL THEN concat('COD-', l.numero_unico::text) ELSE min(row_id.codigo)::text END as codigo")
            ->selectRaw("CASE WHEN {$isCiot} THEN COALESCE(MAX(op_posto.valor_pago), 0) ELSE MAX(li.valor) END as valor")
            ->selectRaw('MAX(li.peso_chegada) as peso_chegada')
            ->selectRaw('MAX(li.data) as data_lancamento')
            ->selectRaw('MAX(li.lancamento_status) as lancamento_status')
            ->selectRaw('BOOL_OR(li.faturado_transportadora) as faturado_transportadora')
            ->addSelect([
                'l.numero_doc',
                'l.numero_unico',
                'l.produto_uuid',
                'ps.nome as produto_nome',
                'ps.codigo as produto_codigo',
                't.pessoa_uuid as transportadora_uuid',
                'transp.id as transportadora_id',
                'transp.nome as razao_social_transportadora',
                'transp.cpf_cnpj as cpf_cnpj_transportadora',
            ])
            ->selectRaw("CASE WHEN {$isCiot} THEN consumo_posto.id ELSE posto.id END as posto_id")
            ->selectRaw("CASE WHEN {$isCiot} THEN consumo_posto.uuid ELSE posto.uuid END as posto_uuid")
            ->selectRaw("CASE WHEN {$isCiot} THEN consumo_posto.nome ELSE posto.nome END as razao_social_posto")
            ->selectRaw("CASE WHEN {$isCiot} THEN consumo_posto.cpf_cnpj ELSE posto.cpf_cnpj END as cpf_cnpj_posto")
            ->selectRaw('MAX(td.nome) as tipo_documento_nome')
            ->selectRaw('MAX(td.uuid::text) as tipo_documento_uuid')
            ->selectRaw("CASE WHEN {$isCiot} THEN motorista.cpf ELSE NULL END as cpf_cnpj_motorista")
            ->selectRaw("CASE WHEN {$isCiot} THEN proprietario.nome ELSE NULL END as razao_social")
            ->selectRaw("CASE WHEN {$isCiot} THEN CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.celular ELSE integracao.payload_entrada_json #>> '{contratado,celular}' END ELSE NULL END as telefone_beneficiado")
            ->selectRaw("CASE WHEN {$isCiot} THEN veiculo.placa ELSE NULL END as placa")
            ->selectRaw("CASE WHEN {$isCiot} THEN integracao.payload_entrada_json #>> '{obs}' ELSE NULL END as observacoes")
            ->selectRaw("CASE WHEN {$isCiot} THEN consumo_posto.nome ELSE NULL END as rede")
            ->selectRaw("CASE WHEN {$isCiot} THEN TRUE ELSE FALSE END as permite_pre_lancamento")
            ->selectRaw("CASE WHEN {$isCiot} THEN (select count(*) from lancamento.lancamento_item as li2 where li2.lancamento_uuid = l.uuid) ELSE 1 END as parcelas_count")
            ->selectRaw("CASE WHEN {$isCiot} THEN exists(select 1 from lancamento.lancamento_item as li3 join faturamento.tipo_documento as td3 on td3.uuid = li3.tipo_documento_uuid where li3.lancamento_uuid = l.uuid and {$this->isSaldoExpression('td3.nome', 'td3.sigla')}) ELSE BOOL_OR({$isSaldo}) END as tem_saldo")
            ->selectRaw("CASE WHEN {$isCiot} THEN (select coalesce(sum(li4.valor), 0) from lancamento.lancamento_item as li4 where li4.lancamento_uuid = l.uuid) ELSE MAX(li.valor) END as valor_total_documento")
            ->joinSub($this->rowNumberSubquery(), 'row_id', function ($join): void {
                $join->on('row_id.uuid', '=', 'li.uuid');
            })
            ->groupByRaw($itemUuid)
            ->groupBy([
                'l.uuid',
                'l.numero_doc',
                'l.numero_unico',
                'l.produto_uuid',
                'ps.nome',
                'ps.codigo',
                'posto.id',
                'posto.uuid',
                'posto.nome',
                'posto.cpf_cnpj',
                'consumo_posto.id',
                'consumo_posto.uuid',
                'consumo_posto.nome',
                'consumo_posto.cpf_cnpj',
                't.pessoa_uuid',
                'transp.id',
                'transp.nome',
                'transp.cpf_cnpj',
                'motorista.cpf',
                'motorista.celular',
                'proprietario.nome',
                'beneficiario.tipo_beneficiario',
                'integracao.payload_entrada_json',
                'veiculo.placa',
            ])
            ->where(function ($query) use ($isCiot, $postoPessoaUuid): void {
                $query->where(function ($nonCiot) use ($isCiot, $postoPessoaUuid): void {
                    $nonCiot->whereRaw("not {$isCiot}")
                        ->where('emp.pessoa_uuid', $postoPessoaUuid);
                })->orWhere(function ($ciot) use ($isCiot): void {
                    $ciot->whereRaw($isCiot)
                        ->whereRaw('COALESCE(op_posto.valor_pago, 0) > 0');
                });
            })
            ->where(function ($query) use ($isDigital, $isCiot): void {
                $query->whereRaw("not {$isDigital}")
                    ->orWhere(function ($digital) use ($isDigital, $isCiot): void {
                        $digital->whereRaw($isDigital)
                            ->whereRaw("not {$isCiot}")
                            ->whereRaw('COALESCE(op.valor_pago, 0) > 0');
                    })
                    ->orWhere(function ($ciot) use ($isCiot): void {
                        $ciot->whereRaw($isCiot)
                            ->whereRaw('COALESCE(op_posto.valor_pago, 0) > 0');
                    });
            });

        return $this->applyFilters($query, $filters);
    }

    private function applyFilters($query, array $filters)
    {
        $produtoCodigos = $this->normalizeProdutoCodigos($filters['produto'] ?? []);

        if ($produtoCodigos !== []) {
            $query->whereIn(DB::raw('upper(ps.codigo)'), $produtoCodigos);
        }

        if (! empty($filters['data_inicial'])) {
            $query->whereDate('li.data', '>=', $filters['data_inicial']);
        }

        if (! empty($filters['data_final'])) {
            $query->whereDate('li.data', '<=', $filters['data_final']);
        }

        if (! empty($filters['empresa_uuid'])) {
            $query->where('li.empresa_uuid', $filters['empresa_uuid']);
        }

        if (! empty($filters['transportadora_uuid'])) {
            $query->where('li.transportadora_uuid', $filters['transportadora_uuid']);
        }

        if (! empty($filters['tipo_documento_uuid'])) {
            $query->where('li.tipo_documento_uuid', $filters['tipo_documento_uuid']);
        }

        if (! empty($filters['numero_doc'])) {
            $query->where('l.numero_doc', 'ilike', '%'.$filters['numero_doc'].'%');
        }

        if (! empty($filters['numero_documento'])) {
            $query->where('l.numero_doc', 'ilike', '%'.$filters['numero_documento'].'%');
        }

        if (! empty($filters['cpf_cnpj_motorista'])) {
            $query->where('motorista.cpf', 'ilike', '%'.$filters['cpf_cnpj_motorista'].'%');
        }

        if (! empty($filters['cpf_cnpj_transportadora'])) {
            $query->where('transp.cpf_cnpj', 'ilike', '%'.$filters['cpf_cnpj_transportadora'].'%');
        }

        if (! empty($filters['placa'])) {
            $query->where(DB::raw('upper(veiculo.placa)'), 'like', '%'.strtoupper((string) $filters['placa']).'%');
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            if ($search !== '') {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('l.numero_doc', 'ilike', '%'.$search.'%')
                        ->orWhere('ps.nome', 'ilike', '%'.$search.'%')
                        ->orWhere('td.nome', 'ilike', '%'.$search.'%');
                });
            }
        }

        if (! empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $query->whereIn('li.lancamento_status', $filters['status']);
            } else {
                $query->where('li.lancamento_status', $filters['status']);
            }
        }

        return $query;
    }

    private function operacoesSubquery()
    {
        return DB::table('lancamento.operacoes')
            ->select('lancamento_item_uuid')
            ->selectRaw('SUM(valor_utilizado) as valor_pago')
            ->groupBy('lancamento_item_uuid');
    }

    private function operacoesPorBeneficiarioSubquery(string $pessoaUuid)
    {
        return DB::table('lancamento.operacoes')
            ->select('lancamento_item_uuid')
            ->selectRaw('SUM(valor_utilizado) as valor_pago')
            ->where('beneficiario_uuid', $pessoaUuid)
            ->groupBy('lancamento_item_uuid');
    }

    private function postoContextoSubquery(string $postoPessoaUuid)
    {
        return DB::table('crm.pessoa')
            ->select('id', 'uuid', 'nome', 'cpf_cnpj')
            ->where('uuid', $postoPessoaUuid);
    }

    private function operacoesSubquerySql(): string
    {
        return 'select lancamento_item_uuid, sum(valor_utilizado) as valor_pago from lancamento.operacoes group by lancamento_item_uuid';
    }

    private function valorDisponivelExpression(string $valorColumn, string $valorPagoColumn): string
    {
        return "GREATEST(COALESCE({$valorColumn}, 0) - COALESCE({$valorPagoColumn}, 0), 0)";
    }

    private function isSaldoExpression(string $nomeColumn, string $siglaColumn): string
    {
        return "(upper(trim(coalesce({$nomeColumn}, ''))) = 'SALDO' OR upper(trim(coalesce({$siglaColumn}, ''))) = 'SD')";
    }

    private function rowNumberSubquery()
    {
        return DB::table('lancamento.lancamento_item as numbered_li')
            ->select([
                'numbered_li.uuid',
            ])
            ->selectRaw('ROW_NUMBER() OVER (ORDER BY numbered_li.created_at DESC, numbered_li.uuid DESC) as codigo');
    }

    private function normalizeProdutoCodigos(array|string $produtoCodigos): array
    {
        if (! is_array($produtoCodigos)) {
            $produtoCodigos = [$produtoCodigos];
        }

        return array_values(array_filter(array_map(
            static fn ($codigo) => strtoupper(trim((string) $codigo)),
            $produtoCodigos
        )));
    }

}
