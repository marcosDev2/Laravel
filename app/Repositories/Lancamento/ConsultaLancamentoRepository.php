<?php

namespace App\Repositories\Lancamento;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ConsultaLancamentoRepository
{
    public function summary(array $filters, string $postoPessoaUuid): array
    {
        $query = $this->baseQuery($filters, $postoPessoaUuid);

        $totals = (clone $query)
            ->select([])
            ->selectRaw('COALESCE(COUNT(*), 0) as total_documentos')
            ->selectRaw('COALESCE(SUM(li.valor), 0) as total_valor_lancado')
            ->first();

        $situacoes = (clone $query)
            ->select([])
            ->selectRaw('li.lancamento_status as status')
            ->selectRaw('COUNT(*) as total_documentos')
            ->selectRaw('COALESCE(SUM(li.valor), 0) as total_valor')
            ->groupBy('li.lancamento_status')
            ->get();

        $produtos = (clone $query)
            ->select([])
            ->selectRaw('l.produto_uuid as produto_uuid')
            ->selectRaw('COALESCE(ps.codigo, \'SEM-CODIGO\') as produto_codigo')
            ->selectRaw('COALESCE(ps.nome, \'Sem produto\') as produto_nome')
            ->selectRaw('COUNT(*) as quantidade_documentos')
            ->selectRaw('COALESCE(SUM(li.valor), 0) as total_valor')
            ->groupBy('l.produto_uuid', 'ps.codigo', 'ps.nome')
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
        $query = $this->baseQuery($filters, $postoPessoaUuid);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            if ($search !== '') {
                $query->where(function ($inner) use ($search) {
                    $inner->where('l.numero_doc', 'ilike', '%' . $search . '%')
                        ->orWhere('ps.nome', 'ilike', '%' . $search . '%')
                        ->orWhere('td.nome', 'ilike', '%' . $search . '%');
                });
            }
        }

        $total = (clone $query)->count();
        $rows = (clone $query)
            ->orderByDesc('li.created_at')
            ->orderByDesc('li.uuid')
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

        if (! empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $query->whereIn('li.lancamento_status', $filters['status']);
            } else {
                $query->where('li.lancamento_status', $filters['status']);
            }
        }

        return $query;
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
