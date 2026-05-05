<?php

namespace App\Actions\Protocolo\Protocolo;

use App\Models\Protocolo\Protocolo;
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
            'status' => $data['status'] ?? Protocolo::STATUS_RECEPCIONADO,
            'pessoa_remetente_uuid' => $data['pessoa_remetente_uuid'] ?? null,
            'pessoa_destinatario_uuid' => $data['pessoa_destinatario_uuid'] ?? null,
            'data_criacao' => $data['data_criacao'] ?? null,
            'observacoes' => $data['observacoes'] ?? null,
        ];

        $protocolo = DB::transaction(fn () => $this->repository->createProtocolo($payload));

        return ['data' => $this->repository->findByUuidOrFail($protocolo->uuid)];
    }
}
