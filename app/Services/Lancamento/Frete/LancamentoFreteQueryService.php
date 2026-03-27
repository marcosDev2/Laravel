<?php

namespace App\Services\Lancamento\Frete;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LancamentoFreteQueryService
{
    private const PRODUTO_FRETE_NOMES = ['DOCUMENTO DE FRETE', 'FRETE DIGITAL'];

    public function execute(string $postoPessoaUuid, array $filters): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 10)));

        $query = $this->baseQuery($filters, $postoPessoaUuid);

        $total = (clone $query)->count();
        $rows = (clone $query)
            ->orderByDesc('li.created_at')
            ->orderByDesc('li.uuid')
            ->forPage($page, $perPage)
            ->get();

        $groups = [];

        foreach ($rows as $row) {
            $postoKey = (string) $row->posto_uuid;
            $transportadoraKey = (string) $row->transportadora_uuid;

            if (! isset($groups[$postoKey])) {
                $groups[$postoKey] = [
                    'id_posto' => $row->posto_id,
                    'razao_social_posto' => $row->razao_social_posto,
                    'cpf_cnpj_posto' => $row->cpf_cnpj_posto,
                    'transportadoras' => [],
                ];
            }

            if (! isset($groups[$postoKey]['transportadoras'][$transportadoraKey])) {
                $groups[$postoKey]['transportadoras'][$transportadoraKey] = [
                    'cnpj_trasnportadora' => $row->cpf_cnpj_transportadora,
                    'id_transportadora' => $row->transportadora_id,
                    'razao_social_transportadora' => $row->razao_social_transportadora,
                    'docs' => [],
                ];
            }

            $groups[$postoKey]['transportadoras'][$transportadoraKey]['docs'][] = [
                'codigo' => (int) $row->codigo,
                'uuid' => $row->lancamento_uuid,
                'status' => $row->lancamento_status,
                'produto' => $row->produto_nome,
                'valor_pag' => $this->formatMoney($row->valor),
                'numero_doc' => $row->numero_doc,
                'data_lancamento' => $this->formatDateTime($row->data_lancamento),
                'nome_tipo_documento' => $row->tipo_documento_nome,
                'cpf_beneficiado' => $row->cpf_cnpj_posto,
                'nome_beneficiado' => $row->razao_social_posto,
                'nome_proprietario' => $row->razao_social_transportadora,
                'cpf_cnpj_proprietario' => $row->cpf_cnpj_transportadora,
                'placa' => null,
                'fat_posto' => null,
                'fat_transp' => (bool) $row->faturado_transportadora,
            ];
        }

        $data = array_values(array_map(function (array $posto) {
            $posto['transportadoras'] = array_values($posto['transportadoras']);

            return $posto;
        }, $groups));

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
            'meta' => $this->meta($paginator),
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];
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
            ->where('l.produto_uuid', $this->resolveProdutoFreteUuid())
            ->where('emp.pessoa_uuid', $postoPessoaUuid);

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

    private function formatDateTime($date): string
    {
        return Carbon::parse($date)->toDateTimeString();
    }

    private function resolveProdutoFreteUuid(): string
    {
        $produtoUuid = DB::table('comercial.produto_servicos')
            ->where('ativo', true)
            ->whereIn(DB::raw('upper(nome)'), self::PRODUTO_FRETE_NOMES)
            ->orderByRaw("case when upper(nome) = 'DOCUMENTO DE FRETE' then 0 else 1 end")
            ->orderBy('nome')
            ->value('uuid');

        if (! $produtoUuid) {
            throw new \RuntimeException('O produto padrao de frete nao esta disponivel.');
        }

        return $produtoUuid;
    }
}
