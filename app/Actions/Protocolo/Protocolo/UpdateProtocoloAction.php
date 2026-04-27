<?php

namespace App\Actions\Protocolo\Protocolo;

use App\Repositories\Protocolo\ProtocoloRepository;
use Illuminate\Support\Facades\DB;

class UpdateProtocoloAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $protocolo = $this->repository->findByUuidOrFail($uuid);

        $payload = [];

        foreach (['codigo', 'barcode', 'data_recepcao', 'data_triagem', 'data_expedicao', 'pessoa_remetente_uuid', 'pessoa_destinatario_uuid', 'data_criacao', 'data_despacho', 'observacao'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        if (array_key_exists('lote_uuid', $data) && $data['lote_uuid'] !== null) {
            $payload['lote_uuid'] = $data['lote_uuid'];
        }

        foreach (['recepcao', 'pre_triagem', 'triagem', 'expedicao', 'cancelado', 'despacho', 'finalizado'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = (bool) $data[$field];
            }
        }

        if (array_key_exists('lote_uuid', $payload)) {
            $this->repository->findLoteByUuidOrFail((string) $payload['lote_uuid']);
        }

        $protocolo = DB::transaction(fn () => empty($payload)
            ? $protocolo
            : $this->repository->updateProtocolo($protocolo, $payload)
        );

        return ['data' => $this->repository->findByUuidOrFail($protocolo->uuid)];
    }
}
