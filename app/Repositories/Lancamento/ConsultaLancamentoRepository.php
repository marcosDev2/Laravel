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
                'li.uuid as lancamento_uuid',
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
        $documentoUuid = "CASE WHEN {$isCiot} THEN l.uuid::text ELSE li.uuid::text END";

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
            ->selectRaw("{$documentoUuid} as lancamento_uuid")
            ->selectRaw('l.uuid::text as documento_lancamento_uuid')
            ->selectRaw("CASE WHEN {$isCiot} THEN NULL ELSE min(li.uuid::text) END as lancamento_item_uuid")
            ->selectRaw("CASE WHEN {$isCiot} THEN 'documento' ELSE 'item' END as uuid_tipo")
            ->selectRaw("CASE WHEN {$isCiot} AND l.numero_unico IS NOT NULL THEN concat('COD-', l.numero_unico::text) ELSE min(row_id.codigo)::text END as codigo")
            ->selectRaw("CASE WHEN {$isCiot} THEN COALESCE(SUM(li.valor), 0) ELSE MAX(li.valor) END as valor")
            ->selectRaw("CASE WHEN {$isCiot} THEN NULL ELSE MAX(li.peso_chegada) END as peso_chegada")
            ->selectRaw('MAX(li.data) as data_lancamento')
            ->selectRaw('MAX(li.lancamento_status) as lancamento_status')
            ->selectRaw('BOOL_OR(li.faturado_transportadora) as faturado_transportadora')
            ->addSelect([
                'l.numero_doc',
                'l.numero_unico',
                'l.produto_uuid',
                'ps.nome as produto_nome',
                'ps.codigo as produto_codigo',
                'posto.id as posto_id',
                'posto.uuid as posto_uuid',
                'posto.nome as razao_social_posto',
                'posto.cpf_cnpj as cpf_cnpj_posto',
                't.pessoa_uuid as transportadora_uuid',
                'transp.id as transportadora_id',
                'transp.nome as razao_social_transportadora',
                'transp.cpf_cnpj as cpf_cnpj_transportadora',
            ])
            ->selectRaw("CASE WHEN {$isCiot} THEN 'CIOT' ELSE MAX(td.nome) END as tipo_documento_nome")
            ->selectRaw("CASE WHEN {$isCiot} THEN NULL ELSE MAX(td.uuid::text) END as tipo_documento_uuid")
            ->selectRaw("CASE WHEN {$isCiot} THEN motorista.cpf ELSE NULL END as cpf_cnpj_motorista")
            ->selectRaw("CASE WHEN {$isCiot} THEN proprietario.nome ELSE NULL END as razao_social")
            ->selectRaw("CASE WHEN {$isCiot} THEN CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.celular ELSE integracao.payload_entrada_json #>> '{contratado,celular}' END ELSE NULL END as telefone_beneficiado")
            ->selectRaw("CASE WHEN {$isCiot} THEN veiculo.placa ELSE NULL END as placa")
            ->selectRaw("CASE WHEN {$isCiot} THEN integracao.payload_entrada_json #>> '{obs}' ELSE NULL END as observacoes")
            ->selectRaw("CASE WHEN {$isCiot} THEN posto.nome ELSE NULL END as rede")
            ->selectRaw("CASE WHEN {$isCiot} THEN TRUE ELSE FALSE END as permite_pre_lancamento")
            ->selectRaw("CASE WHEN {$isCiot} THEN COUNT(li.uuid) ELSE 1 END as parcelas_count")
            ->selectRaw("CASE WHEN {$isCiot} THEN BOOL_OR(upper(td.sigla) = 'SD') ELSE upper(MAX(td.sigla)) = 'SD' END as tem_saldo")
            ->joinSub($this->rowNumberSubquery(), 'row_id', function ($join): void {
                $join->on('row_id.uuid', '=', 'li.uuid');
            })
            ->where('emp.pessoa_uuid', $postoPessoaUuid)
            ->groupByRaw($documentoUuid)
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
            ]);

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

        $digitalProdutoCodigos = $this->digitalProdutoCodigos();
        $placeholders = implode(', ', array_fill(0, count($digitalProdutoCodigos), '?'));

        $query->havingRaw(
            "upper(coalesce(ps.codigo, '')) not in ({$placeholders}) or COALESCE(SUM(op.valor_pago), 0) > 0",
            $digitalProdutoCodigos
        );

        return $query;
    }

    private function operacoesSubquery()
    {
        return DB::table('lancamento.operacoes')
            ->select('lancamento_item_uuid')
            ->selectRaw('SUM(valor_utilizado) as valor_pago')
            ->groupBy('lancamento_item_uuid');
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

    /**
     * @return array<int, string>
     */
    private function digitalProdutoCodigos(): array
    {
        return ['CIOT', 'FRETE_DIGITAL'];
    }
}
