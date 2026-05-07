<?php

namespace App\Repositories\Posto;

use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConsultaParcelasBeneficiadoRepository
{
    /**
     * @param  array{type: string, includes_beneficiado: bool, filters: array<string, string>}  $attempt
     * @return Collection<int, object>
     */
    public function search(string $postoPessoaUuid, array $attempt): Collection
    {
        $query = $this->baseQuery($postoPessoaUuid);
        $filters = $attempt['filters'];

        switch ($attempt['type']) {
            case 'beneficiado_cte_transportadora_placa':
                $this->applyBeneficiadoFilter($query, $filters['cnpj_cpf_beneficiado']);

                $query
                    ->where('l.numero_doc', $filters['cte'])
                    ->where('transp.cpf_cnpj', $filters['cpf_cnpj_transportadora'])
                    ->whereRaw('upper(coalesce(veiculo.placa, \'\')) = ?', [$filters['placa_caminhao']]);
                break;

            case 'beneficiado_transportadora_placa':
                $this->applyBeneficiadoFilter($query, $filters['cnpj_cpf_beneficiado']);

                $query
                    ->where('transp.cpf_cnpj', $filters['cpf_cnpj_transportadora'])
                    ->whereRaw('upper(coalesce(veiculo.placa, \'\')) = ?', [$filters['placa_caminhao']]);
                break;

            case 'beneficiado_cte_transportadora':
                $this->applyBeneficiadoFilter($query, $filters['cnpj_cpf_beneficiado']);

                $query
                    ->where('l.numero_doc', $filters['cte'])
                    ->where('transp.cpf_cnpj', $filters['cpf_cnpj_transportadora']);
                break;

            case 'transportadora_placa_or_cte_transportadora':
                $query->where(function ($or) use ($filters): void {
                    $or->where(function ($transportadoraPlaca) use ($filters): void {
                        $transportadoraPlaca->where('transp.cpf_cnpj', $filters['cpf_cnpj_transportadora'])
                            ->whereRaw('upper(coalesce(veiculo.placa, \'\')) = ?', [$filters['placa_caminhao']]);
                    })->orWhere(function ($cteTransportadora) use ($filters): void {
                        $cteTransportadora->where('l.numero_doc', $filters['cte'])
                            ->where('transp.cpf_cnpj', $filters['cpf_cnpj_transportadora']);
                    });
                });
                break;

            case 'beneficiado':
                $this->applyBeneficiadoFilter($query, $filters['cnpj_cpf_beneficiado']);
                break;
        }

        return $query->get();
    }

    public function shouldDisableLancarCarta(string $cpfCnpjTransportadora): bool
    {
        $mapperTable = 'rl_mapper_produto_transportadora';
        $configTable = 'rl_produto_transp_cf';

        if (! Schema::hasTable($mapperTable) || ! Schema::hasTable($configTable)) {
            return false;
        }

        $mapperColumns = collect(Schema::getColumnListing($mapperTable));
        $configColumns = collect(Schema::getColumnListing($configTable));

        $cpfColumn = $this->firstAvailableColumn($mapperColumns, [
            'cpf_cnpj_transportadora',
            'cnpj_cpf_transportadora',
        ]);
        $mapperKey = $this->firstAvailableColumn($mapperColumns, [
            'uuid',
            'id',
            'mapper_produto_transportadora_uuid',
            'id_rl_mapper_produto_transportadora',
        ]);
        $configMapperKey = $this->firstAvailableColumn($configColumns, [
            'mapper_produto_transportadora_uuid',
            'rl_mapper_produto_transportadora_uuid',
            'id_rl_mapper_produto_transportadora',
            'mapper_produto_transportadora_id',
        ]);
        $produtoColumn = $this->firstAvailableColumn($configColumns, [
            'produto_id',
            'id_produto',
        ]);

        if (
            $cpfColumn === null
            || $mapperKey === null
            || $configMapperKey === null
            || ! $configColumns->contains('ativo')
            || ! $configColumns->contains('emissao_posto')
        ) {
            return false;
        }

        try {
            $query = DB::table($mapperTable.' as mapper')
                ->join($configTable.' as config', 'config.'.$configMapperKey, '=', 'mapper.'.$mapperKey)
                ->where('mapper.'.$cpfColumn, $cpfCnpjTransportadora)
                ->select('config.ativo', 'config.emissao_posto');

            if ($produtoColumn !== null) {
                $query->where('config.'.$produtoColumn, 2);
            }

            $row = $query->first();
        } catch (QueryException) {
            return false;
        }

        return $row !== null
            && ! (bool) $row->ativo
            && ! (bool) $row->emissao_posto;
    }

    private function baseQuery(string $postoPessoaUuid)
    {
        $isCiot = "upper(coalesce(ps.codigo, '')) = 'CIOT'";
        $valorDisponivelCiot = "GREATEST(COALESCE(li.valor, 0) - COALESCE(op.valor_pago, 0), 0)";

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
            ->whereIn(DB::raw('upper(coalesce(ps.codigo, \'\'))'), ['CIOT', 'DFD'])
            ->whereIn('li.lancamento_beneficiario_status', ['D', 'P', 'B'])
            ->where(function ($query) use ($isCiot, $valorDisponivelCiot): void {
                $query->whereRaw("not {$isCiot}")
                    ->orWhereRaw("{$valorDisponivelCiot} > 0");
            })
            ->select([
                'l.uuid as lancamento_uuid',
                'li.uuid as lancamento_item_uuid',
                'td.uuid as tipo_documento_uuid',
                'td.nome as descricao',
                'td.sigla as sigla_tipo_doc',
                'li.lancamento_beneficiario_status as status_lancamento_posto',
                'li.cnpj_cpf_beneficiario as cnpj_cpf_beneficiado',
                'li.data as liberacao',
                'li.data as data_declaracao',
                'l.numero_doc',
                't.uuid as transportadora_uuid',
                'transp.id as transportadora_id',
                'transp.cpf_cnpj as cpf_cnpj_transportadora',
                'transp.nome as razao_social_transportadora',
            ])
            ->selectRaw("CASE WHEN {$isCiot} THEN {$valorDisponivelCiot} ELSE COALESCE(li.saldo_residual, 0) END as saldo_residual")
            ->selectRaw("CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.nome ELSE proprietario.nome END as nome_beneficiado")
            ->selectRaw("CASE WHEN beneficiario.tipo_beneficiario = 'M' THEN motorista.celular ELSE integracao.payload_entrada_json #>> '{contratado,celular}' END as telefone_beneficiado")
            ->selectRaw("upper(coalesce(ps.codigo, '')) as nome_produto")
            ->selectRaw('l.numero_doc as cte')
            ->selectRaw('veiculo.placa as placa_caminhao')
            ->selectRaw("integracao.payload_entrada_json #>> '{obs}' as obs")
            ->selectRaw('NULL::timestamp as data_bloqueio')
            ->orderBy('transp.nome')
            ->orderBy('l.numero_doc')
            ->orderBy('li.data')
            ->orderBy('td.sigla');
    }

    private function operacoesSubquery()
    {
        return DB::table('lancamento.operacoes')
            ->select('lancamento_item_uuid')
            ->selectRaw('SUM(valor_utilizado) as valor_pago')
            ->groupBy('lancamento_item_uuid');
    }

    private function applyBeneficiadoFilter(mixed $query, string $cpfCnpjBeneficiado): void
    {
        $query->where(function ($beneficiado) use ($cpfCnpjBeneficiado): void {
            $beneficiado->where(function ($motorista) use ($cpfCnpjBeneficiado): void {
                $motorista->where('beneficiario.tipo_beneficiario', 'M')
                    ->where('motorista.cpf', $cpfCnpjBeneficiado);
            })->orWhere(function ($proprietario) use ($cpfCnpjBeneficiado): void {
                $proprietario->where('beneficiario.tipo_beneficiario', 'P')
                    ->where('proprietario.cpf_cnpj', $cpfCnpjBeneficiado);
            })->orWhere('li.cnpj_cpf_beneficiario', $cpfCnpjBeneficiado);
        });
    }

    private function firstAvailableColumn(Collection $columns, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if ($columns->contains($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
