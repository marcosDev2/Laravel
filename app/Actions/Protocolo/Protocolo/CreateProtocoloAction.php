<?php

namespace App\Actions\Protocolo\Protocolo;

use App\Repositories\Protocolo\ProtocoloRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateProtocoloAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $this->repository->findLoteByUuidOrFail((string) $data['lote_uuid']);

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'lote_uuid' => $data['lote_uuid'],
            'codigo' => $data['codigo'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'recepcao' => array_key_exists('recepcao', $data) ? (bool) $data['recepcao'] : false,
            'data_recepcao' => $data['data_recepcao'] ?? null,
            'pre_triagem' => array_key_exists('pre_triagem', $data) ? (bool) $data['pre_triagem'] : false,
            'triagem' => array_key_exists('triagem', $data) ? (bool) $data['triagem'] : false,
            'data_triagem' => $data['data_triagem'] ?? null,
            'expedicao' => array_key_exists('expedicao', $data) ? (bool) $data['expedicao'] : false,
            'data_expedicao' => $data['data_expedicao'] ?? null,
            'pessoa_remetente_uuid' => $data['pessoa_remetente_uuid'] ?? null,
            'pessoa_destinatario_uuid' => $data['pessoa_destinatario_uuid'] ?? null,
            'cancelado' => array_key_exists('cancelado', $data) ? (bool) $data['cancelado'] : false,
            'data_criacao' => $data['data_criacao'] ?? null,
            'despacho' => array_key_exists('despacho', $data) ? (bool) $data['despacho'] : false,
            'data_despacho' => $data['data_despacho'] ?? null,
            'finalizado' => array_key_exists('finalizado', $data) ? (bool) $data['finalizado'] : false,
            'observacao' => $data['observacao'] ?? null,
        ];

        $protocolo = DB::transaction(fn () => $this->repository->createProtocolo($payload));

        return ['data' => $this->repository->findByUuidOrFail($protocolo->uuid)];
    }
}
