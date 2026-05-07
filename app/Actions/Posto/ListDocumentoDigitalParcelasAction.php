<?php

namespace App\Actions\Posto;

use App\Repositories\Posto\DocumentoDigitalRepository;
use Illuminate\Support\Carbon;

class ListDocumentoDigitalParcelasAction
{
    public function __construct(
        private readonly DocumentoDigitalRepository $repository,
    ) {}

    public function execute(string $lancamentoUuid, string $postoPessoaUuid): array
    {
        return $this->repository->parcelas($lancamentoUuid, $postoPessoaUuid)
            ->map(fn (object $row): array => [
                'uuid' => (string) $row->uuid,
                'lancamento_item_uuid' => (string) $row->lancamento_item_uuid,
                'lancamento_uuid' => (string) $row->lancamento_uuid,
                'codigo' => (string) $row->codigo,
                'numero_documento' => $row->numero_documento,
                'tipo_documento_uuid' => $row->tipo_documento_uuid,
                'tipo_documento' => $row->tipo_documento,
                'tipo_documento_sigla' => $row->tipo_documento_sigla,
                'valor' => (float) $row->valor,
                'valor_pago' => (float) $row->valor_pago,
                'valor_disponivel' => (float) $row->valor_disponivel,
                'data_liberacao' => $row->data_liberacao ? Carbon::parse($row->data_liberacao)->toDateTimeString() : null,
                'produto' => $this->formatProdutoCodigo((string) $row->produto_codigo),
                'produto_codigo' => $this->formatProdutoCodigo((string) $row->produto_codigo),
                'cpf_cnpj_motorista' => $row->cpf_cnpj_motorista,
                'razao_social' => $row->razao_social,
                'telefone_beneficiado' => $row->telefone_beneficiado,
                'placa' => $row->placa,
                'observacoes' => $row->observacoes,
                'rede' => $row->rede,
                'permite_pre_lancamento' => (bool) $row->permite_pre_lancamento,
                'status' => $row->lancamento_status,
                'liberado' => (bool) $row->liberado,
            ])
            ->values()
            ->all();
    }

    private function formatProdutoCodigo(string $codigo): string
    {
        return strtoupper(trim($codigo)) === 'DFD' ? 'FRETE_DIGITAL' : $codigo;
    }
}
