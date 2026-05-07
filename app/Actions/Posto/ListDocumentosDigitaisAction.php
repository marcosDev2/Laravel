<?php

namespace App\Actions\Posto;

use App\Repositories\Posto\DocumentoDigitalRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class ListDocumentosDigitaisAction
{
    public function __construct(
        private readonly DocumentoDigitalRepository $repository,
    ) {}

    public function execute(string $postoPessoaUuid, array $filters, int $page, int $perPage): LengthAwarePaginator
    {
        $paginator = $this->repository->paginate($filters, $postoPessoaUuid, $page, $perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (object $row): array => $this->formatDocumento($row))
        );

        return $paginator;
    }

    private function formatDocumento(object $row): array
    {
        $produtoCodigo = $this->formatProdutoCodigo((string) $row->produto_codigo);

        return [
            'uuid' => (string) $row->uuid,
            'lancamento_uuid' => (string) $row->lancamento_uuid,
            'lancamento_item_uuid' => $row->lancamento_item_uuid,
            'codigo' => (string) $row->codigo,
            'numero_documento' => $row->numero_documento,
            'numero_doc' => $row->numero_documento,
            'tipo_documento' => $row->tipo_documento,
            'valor' => (float) $row->valor,
            'valor_disponivel' => (float) $row->valor_pag,
            'valor_pago' => (float) $row->valor_pago,
            'cpf_cnpj_motorista' => $row->cpf_cnpj_motorista,
            'razao_social' => $row->razao_social,
            'telefone_beneficiado' => $row->telefone_beneficiado,
            'produto' => $produtoCodigo,
            'produto_codigo' => $produtoCodigo,
            'placa' => $row->placa,
            'observacoes' => $row->observacoes,
            'rede' => $row->rede,
            'permite_pre_lancamento' => (bool) $row->permite_pre_lancamento,
            'valor_total' => (float) $row->valor_total,
            'parcelas_count' => (int) $row->parcelas_count,
            'tem_saldo' => (bool) $row->tem_saldo,
            'status' => $row->lancamento_status,
            'data_lancamento' => $row->data_lancamento ? Carbon::parse($row->data_lancamento)->toDateTimeString() : null,
        ];
    }

    private function formatProdutoCodigo(string $codigo): string
    {
        return strtoupper(trim($codigo)) === 'DFD' ? 'FRETE_DIGITAL' : $codigo;
    }
}
