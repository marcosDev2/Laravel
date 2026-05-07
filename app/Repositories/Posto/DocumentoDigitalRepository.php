<?php

namespace App\Repositories\Posto;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DocumentoDigitalRepository
{
    public function paginate(array $filters, string $postoPessoaUuid, int $page, int $perPage): LengthAwarePaginator
    {
        $query = $this->baseDocumentosQuery($filters, $postoPessoaUuid);
        $total = DB::query()->fromSub(clone $query, 'documentos_digitais')->count();
        $rows = (clone $query)
            ->orderByDesc('data_lancamento')
            ->orderByDesc('uuid')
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

    public function findOrFail(string $uuid, string $postoPessoaUuid): object
    {
        $row = $this->baseDocumentosQuery([], $postoPessoaUuid)
            ->where(function ($query) use ($uuid): void {
                $query->where('l.uuid', $uuid)
                    ->orWhere('li.uuid', $uuid);
            })
            ->first();

        if ($row === null) {
            throw new HttpException(404, 'Documento digital nao encontrado.');
        }

        return $row;
    }

    public function findCiotForConsumptionOrFail(string $uuid): object
    {
        $row = $this->baseCiotConsumptionQuery()
            ->where(function ($query) use ($uuid): void {
                $query->where('l.uuid', $uuid)
                    ->orWhere('li.uuid', $uuid);
            })
            ->first();

        if ($row === null) {
            throw new HttpException(404, 'Documento digital nao encontrado.');
        }

        return $row;
    }

    /**
     * @return Collection<int, object>
     */
    public function parcelas(string $lancamentoUuid, string $postoPessoaUuid): Collection
    {
        $isSaldo = $this->isSaldoExpression('td.nome', 'td.sigla');

        $exists = DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->leftJoin('comercial.produto_servicos as ps', 'ps.uuid', '=', 'l.produto_uuid')
            ->where('l.uuid', $lancamentoUuid)
            ->where('emp.pessoa_uuid', $postoPessoaUuid)
            ->whereIn(DB::raw('upper(coalesce(ps.codigo, \'\'))'), $this->defaultProdutoCodigos())
            ->exists();

        if (! $exists) {
            throw new HttpException(404, 'Documento digital nao encontrado.');
        }

        return DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->join('crm.pessoa as posto', 'posto.uuid', '=', 'emp.pessoa_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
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
            ->where('l.uuid', $lancamentoUuid)
            ->where('emp.pessoa_uuid', $postoPessoaUuid)
            ->whereRaw('COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0) > 0')
            ->select([
                'li.uuid as uuid',
                'li.uuid as lancamento_item_uuid',
                'li.lancamento_uuid',
                'li.tipo_documento_uuid',
                'li.data as data_liberacao',
                'li.lancamento_status',
                'li.liberado',
                'l.numero_doc as numero_documento',
                'td.nome as tipo_documento',
                'td.sigla as tipo_documento_sigla',
                'ps.codigo as produto_codigo',
                'motorista.cpf as cpf_cnpj_motorista',
                'proprietario.nome as razao_social',
                'veiculo.placa',
                'posto.nome as rede',
            ])
            ->selectRaw("CASE WHEN l.numero_unico IS NOT NULL THEN concat('COD-', l.numero_unico::text) ELSE li.uuid::text END as codigo")
            ->selectRaw('COALESCE(li.valor, 0) as valor')
            ->selectRaw('COALESCE(op.valor_pago, 0) as valor_pago')
            ->selectRaw('GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0) as valor_disponivel')
            ->selectRaw("CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.celular ELSE integracao.payload_entrada_json #>> '{contratado,celular}' END as telefone_beneficiado")
            ->selectRaw("integracao.payload_entrada_json #>> '{obs}' as observacoes")
            ->selectRaw('TRUE as permite_pre_lancamento')
            ->orderByRaw("CASE WHEN {$isSaldo} THEN 1 ELSE 0 END")
            ->orderBy('li.data')
            ->orderBy('td.sigla')
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function parcelasCiotForConsumption(string $lancamentoUuid): Collection
    {
        return $this->baseParcelasCiotConsumptionQuery()
            ->where('l.uuid', $lancamentoUuid)
            ->get();
    }

    private function baseDocumentosQuery(array $filters, string $postoPessoaUuid)
    {
        $isCiot = "upper(coalesce(ps.codigo, '')) = 'CIOT'";
        $isSaldo = $this->isSaldoExpression('td.nome', 'td.sigla');
        $documentoUuid = "CASE WHEN {$isCiot} THEN l.uuid::text ELSE li.uuid::text END";
        $valorDisponivelItem = $this->valorDisponivelExpression('li.valor', 'op.valor_pago');
        $valorPagoDisponivelItem = "CASE WHEN {$valorDisponivelItem} > 0 THEN COALESCE(op.valor_pago, 0) ELSE 0 END";
        $parcelaDisponivelItem = "CASE WHEN {$valorDisponivelItem} > 0 THEN 1 ELSE 0 END";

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
            ->selectRaw("{$documentoUuid} as uuid")
            ->selectRaw('l.uuid::text as lancamento_uuid')
            ->selectRaw("CASE WHEN {$isCiot} THEN NULL ELSE min(li.uuid::text) END as lancamento_item_uuid")
            ->selectRaw("CASE WHEN {$isCiot} AND l.numero_unico IS NOT NULL THEN concat('COD-', l.numero_unico::text) ELSE min(row_id.codigo)::text END as codigo")
            ->selectRaw("CASE WHEN {$isCiot} THEN 'CIOT' ELSE MAX(td.nome) END as tipo_documento")
            ->selectRaw("CASE WHEN {$isCiot} THEN COALESCE(SUM({$valorDisponivelItem}), 0) ELSE MAX({$valorDisponivelItem}) END as valor")
            ->selectRaw("CASE WHEN {$isCiot} THEN COALESCE(SUM({$valorDisponivelItem}), 0) ELSE MAX({$valorDisponivelItem}) END as valor_pag")
            ->selectRaw("CASE WHEN {$isCiot} THEN COALESCE(SUM({$valorPagoDisponivelItem}), 0) ELSE MAX({$valorPagoDisponivelItem}) END as valor_pago")
            ->selectRaw("CASE WHEN {$isCiot} THEN COALESCE(SUM({$valorDisponivelItem}), 0) ELSE MAX({$valorDisponivelItem}) END as valor_total")
            ->selectRaw('MAX(li.data) as data_lancamento')
            ->selectRaw('MAX(li.lancamento_status) as lancamento_status')
            ->selectRaw('l.numero_doc as numero_documento')
            ->selectRaw('ps.codigo as produto_codigo')
            ->selectRaw("CASE WHEN {$isCiot} THEN motorista.cpf ELSE NULL END as cpf_cnpj_motorista")
            ->selectRaw("CASE WHEN {$isCiot} THEN proprietario.nome ELSE transp.nome END as razao_social")
            ->selectRaw("CASE WHEN {$isCiot} THEN CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.celular ELSE integracao.payload_entrada_json #>> '{contratado,celular}' END ELSE NULL END as telefone_beneficiado")
            ->selectRaw("CASE WHEN {$isCiot} THEN veiculo.placa ELSE NULL END as placa")
            ->selectRaw("CASE WHEN {$isCiot} THEN integracao.payload_entrada_json #>> '{obs}' ELSE NULL END as observacoes")
            ->selectRaw("CASE WHEN {$isCiot} THEN posto.nome ELSE NULL END as rede")
            ->selectRaw('TRUE as permite_pre_lancamento')
            ->selectRaw("CASE WHEN {$isCiot} THEN SUM({$parcelaDisponivelItem}) ELSE 1 END as parcelas_count")
            ->selectRaw("BOOL_OR({$isSaldo} AND {$valorDisponivelItem} > 0) as tem_saldo")
            ->joinSub($this->rowNumberSubquery(), 'row_id', function ($join): void {
                $join->on('row_id.uuid', '=', 'li.uuid');
            })
            ->where('emp.pessoa_uuid', $postoPessoaUuid)
            ->whereIn(DB::raw('upper(coalesce(ps.codigo, \'\'))'), $this->normalizeProdutoCodigos($filters['produto'] ?? $this->defaultProdutoCodigos()))
            ->groupByRaw($documentoUuid)
            ->groupBy([
                'l.uuid',
                'l.numero_doc',
                'l.numero_unico',
                'ps.codigo',
                'posto.nome',
                'transp.nome',
                'motorista.cpf',
                'motorista.celular',
                'proprietario.nome',
                'beneficiario.tipo_beneficiario',
                'integracao.payload_entrada_json',
                'veiculo.placa',
            ]);

        return $this->applyFilters($query, $filters);
    }

    private function baseCiotConsumptionQuery()
    {
        return DB::table('lancamento.lancamento_item as li')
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
            ->whereRaw("upper(coalesce(ps.codigo, '')) = 'CIOT'")
            ->whereRaw('COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0) > 0')
            ->selectRaw('l.uuid::text as uuid')
            ->selectRaw('l.uuid::text as lancamento_uuid')
            ->selectRaw('NULL as lancamento_item_uuid')
            ->selectRaw("CASE WHEN l.numero_unico IS NOT NULL THEN concat('COD-', l.numero_unico::text) ELSE min(row_id.codigo)::text END as codigo")
            ->selectRaw("'CIOT' as tipo_documento")
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0)), 0) as valor')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0)), 0) as valor_pag')
            ->selectRaw('COALESCE(SUM(CASE WHEN GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0) > 0 THEN COALESCE(op.valor_pago, 0) ELSE 0 END), 0) as valor_pago')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0)), 0) as valor_total')
            ->selectRaw('MAX(li.data) as data_lancamento')
            ->selectRaw('MAX(li.lancamento_status) as lancamento_status')
            ->selectRaw('l.numero_doc as numero_documento')
            ->selectRaw('ps.codigo as produto_codigo')
            ->selectRaw('motorista.cpf as cpf_cnpj_motorista')
            ->selectRaw('proprietario.nome as razao_social')
            ->selectRaw("CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.celular ELSE integracao.payload_entrada_json #>> '{contratado,celular}' END as telefone_beneficiado")
            ->selectRaw('veiculo.placa as placa')
            ->selectRaw("integracao.payload_entrada_json #>> '{obs}' as observacoes")
            ->selectRaw('posto.nome as rede')
            ->selectRaw('TRUE as permite_pre_lancamento')
            ->selectRaw("SUM(CASE WHEN GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0) > 0 THEN 1 ELSE 0 END) as parcelas_count")
            ->selectRaw("BOOL_OR({$this->isSaldoExpression('td.nome', 'td.sigla')} AND GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0) > 0) as tem_saldo")
            ->joinSub($this->rowNumberSubquery(), 'row_id', function ($join): void {
                $join->on('row_id.uuid', '=', 'li.uuid');
            })
            ->groupBy([
                'l.uuid',
                'l.numero_doc',
                'l.numero_unico',
                'ps.codigo',
                'posto.nome',
                'motorista.cpf',
                'motorista.celular',
                'proprietario.nome',
                'beneficiario.tipo_beneficiario',
                'integracao.payload_entrada_json',
                'veiculo.placa',
            ]);
    }

    private function baseParcelasCiotConsumptionQuery()
    {
        $isSaldo = $this->isSaldoExpression('td.nome', 'td.sigla');

        return DB::table('lancamento.lancamento_item as li')
            ->join('lancamento.lancamento as l', 'l.uuid', '=', 'li.lancamento_uuid')
            ->join('crm.empresa as emp', 'emp.uuid', '=', 'li.empresa_uuid')
            ->join('crm.pessoa as posto', 'posto.uuid', '=', 'emp.pessoa_uuid')
            ->join('faturamento.tipo_documento as td', 'td.uuid', '=', 'li.tipo_documento_uuid')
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
            ->whereRaw("upper(coalesce(ps.codigo, '')) = 'CIOT'")
            ->whereRaw('COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0) > 0')
            ->select([
                'li.uuid as uuid',
                'li.uuid as lancamento_item_uuid',
                'li.lancamento_uuid',
                'li.tipo_documento_uuid',
                'li.data as data_liberacao',
                'li.lancamento_status',
                'li.liberado',
                'l.numero_doc as numero_documento',
                'td.nome as tipo_documento',
                'td.sigla as tipo_documento_sigla',
                'ps.codigo as produto_codigo',
                'motorista.cpf as cpf_cnpj_motorista',
                'proprietario.nome as razao_social',
                'veiculo.placa',
                'posto.nome as rede',
            ])
            ->selectRaw("CASE WHEN l.numero_unico IS NOT NULL THEN concat('COD-', l.numero_unico::text) ELSE li.uuid::text END as codigo")
            ->selectRaw('COALESCE(li.valor, 0) as valor')
            ->selectRaw('COALESCE(op.valor_pago, 0) as valor_pago')
            ->selectRaw('GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0) as valor_disponivel')
            ->selectRaw("CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.celular ELSE integracao.payload_entrada_json #>> '{contratado,celular}' END as telefone_beneficiado")
            ->selectRaw("integracao.payload_entrada_json #>> '{obs}' as observacoes")
            ->selectRaw('TRUE as permite_pre_lancamento')
            ->orderByRaw("CASE WHEN {$isSaldo} THEN 1 ELSE 0 END")
            ->orderBy('li.data')
            ->orderBy('td.sigla');
    }

    private function applyFilters($query, array $filters)
    {
        if (! empty($filters['codigo'])) {
            $codigo = trim((string) $filters['codigo']);
            $codigoNumero = preg_replace('/^COD-/i', '', $codigo);

            $query->where(function ($inner) use ($codigo, $codigoNumero): void {
                $inner->whereRaw("concat('COD-', l.numero_unico::text) ilike ?", ['%'.$codigo.'%'])
                    ->orWhereRaw('l.numero_unico::text ilike ?', ['%'.$codigoNumero.'%']);
            });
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

        $query->havingRaw('COALESCE(SUM('.$this->valorDisponivelExpression('li.valor', 'op.valor_pago').'), 0) > 0');

        return $query;
    }

    private function valorDisponivelExpression(string $valorColumn, string $valorPagoColumn): string
    {
        return "GREATEST(COALESCE({$valorColumn}, 0) - COALESCE({$valorPagoColumn}, 0), 0)";
    }

    private function isSaldoExpression(string $nomeColumn, string $siglaColumn): string
    {
        return "(upper(trim(coalesce({$nomeColumn}, ''))) = 'SALDO' OR upper(trim(coalesce({$siglaColumn}, ''))) = 'SD')";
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
            ->select('numbered_li.uuid')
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
    private function defaultProdutoCodigos(): array
    {
        return ['CIOT', 'DFD', 'FRETE_DIGITAL'];
    }
}
