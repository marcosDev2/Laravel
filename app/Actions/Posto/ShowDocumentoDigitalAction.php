<?php

namespace App\Actions\Posto;

use App\Repositories\Posto\DocumentoDigitalRepository;
use Illuminate\Support\Carbon;

class ShowDocumentoDigitalAction
{
    public function __construct(
        private readonly DocumentoDigitalRepository $repository,
    ) {}

    public function execute(string $uuid, string $postoPessoaUuid): array
    {
        $row = $this->repository->findOrFail($uuid, $postoPessoaUuid);

        return [
            'uuid' => (string) $row->uuid,
            'lancamento_uuid' => (string) $row->lancamento_uuid,
            'lancamento_item_uuid' => $row->lancamento_item_uuid,
            'codigo' => (string) $row->codigo,
            'numero_documento' => $row->numero_documento,
            'numero_doc' => $row->numero_documento,
            'tipo_documento' => $row->tipo_documento,
            'valor' => (float) $row->valor,
            'valor_pag' => (float) $row->valor_pag,
            'valor_pago' => (float) $row->valor_pago,
            'cpf_cnpj_motorista' => $row->cpf_cnpj_motorista,
            'razao_social' => $row->razao_social,
            'telefone_beneficiado' => $row->telefone_beneficiado,
            'produto' => $row->produto_codigo,
            'produto_codigo' => $row->produto_codigo,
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
}
