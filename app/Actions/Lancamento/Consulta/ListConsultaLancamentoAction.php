<?php

namespace App\Actions\Lancamento\Consulta;

use App\Repositories\Lancamento\ConsultaLancamentoRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class ListConsultaLancamentoAction
{
    public function __construct(
        private readonly ConsultaLancamentoRepository $repository,
    ) {}

    public function execute(string $postoPessoaUuid, array $filters): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 10)));

        $paginator = $this->repository->paginate($filters, $postoPessoaUuid, $page, $perPage);
        $rows = $paginator->getCollection();

        $groups = [];

        foreach ($rows as $row) {
            $postoKey = $row->posto_uuid;
            $transportadoraKey = $row->transportadora_uuid ?? 'sem-transportadora';
            $produtoCodigo = $this->formatProdutoCodigo((string) $row->produto_codigo);
            $produtoNome = $this->formatProdutoNome((string) $row->produto_nome, $produtoCodigo);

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
                    'cpf_cnpj_transportadora' => $row->cpf_cnpj_transportadora,
                    'id_transportadora' => $row->transportadora_id,
                    'razao_social_transportadora' => $row->razao_social_transportadora,
                    'docs' => [],
                ];
            }

            $isCiot = $produtoCodigo === 'CIOT';

            $doc = [
                'codigo' => $isCiot ? (string) $row->codigo : (int) $row->codigo,
                'uuid' => $row->lancamento_uuid,
                'uuid_tipo' => $row->uuid_tipo,
                'lancamento_uuid' => $row->documento_lancamento_uuid,
                'lancamento_item_uuid' => $row->lancamento_item_uuid,
                'status' => $row->lancamento_status,
                'produto' => $produtoNome,
                'produto_codigo' => $produtoCodigo,
                'valor_pag' => (string) $row->valor,
                'valor' => (float) $row->valor,
                'peso_chegada' => $row->peso_chegada !== null ? (float) $row->peso_chegada : null,
                'numero_doc' => $row->numero_doc,
                'numero_documento' => $row->numero_doc,
                'data_lancamento' => $this->formatDateTime($row->data_lancamento),
                'tipo_documento_uuid' => $row->tipo_documento_uuid,
                'tipo_documento' => $row->tipo_documento_nome,
                'nome_tipo_documento' => $row->tipo_documento_nome,
                'cpf_beneficiado' => null,
                'nome_beneficiado' => null,
                'nome_proprietario' => null,
                'cpf_cnpj_proprietario' => null,
                'placa' => $row->placa ?? null,
                'fat_posto' => null,
                'fat_transp' => (bool) $row->faturado_transportadora,
            ];

            if ($isCiot) {
                $doc = array_merge($doc, [
                    'cpf_cnpj_motorista' => $row->cpf_cnpj_motorista,
                    'razao_social' => $row->razao_social,
                    'telefone_beneficiado' => $row->telefone_beneficiado,
                    'produto' => $produtoCodigo,
                    'observacoes' => $row->observacoes,
                    'rede' => $row->rede,
                    'permite_pre_lancamento' => (bool) $row->permite_pre_lancamento,
                    'valor_total' => (float) $row->valor_total_documento,
                    'parcelas_count' => (int) $row->parcelas_count,
                    'tem_saldo' => (bool) $row->tem_saldo,
                ]);
            }

            $groups[$postoKey]['transportadoras'][$transportadoraKey]['docs'][] = $doc;
        }

        $data = array_values(array_map(function (array $posto) {
            $posto['transportadoras'] = array_values($posto['transportadoras']);

            return $posto;
        }, $groups));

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

    public function summary(string $postoPessoaUuid, array $filters): array
    {
        return $this->repository->summary($filters, $postoPessoaUuid);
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

    private function formatDateTime($date): string
    {
        return Carbon::parse($date)->toDateTimeString();
    }

    private function formatProdutoCodigo(string $codigo): string
    {
        return strtoupper(trim($codigo)) === 'DFD' ? 'FRETE_DIGITAL' : $codigo;
    }

    private function formatProdutoNome(string $nome, string $codigo): string
    {
        return $codigo === 'FRETE_DIGITAL' ? 'FRETE DIGITAL' : $nome;
    }
}
