<?php

namespace App\Actions\Protocolo\Lote;

use App\Repositories\Protocolo\ProtocoloRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateLoteAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $lote = $this->repository->findLoteByUuidOrFail($uuid);

        $payload = [];

        if (array_key_exists('codigo', $data)) {
            $codigo = trim((string) $data['codigo']);

            if ($this->repository->existsLoteByCodigo($codigo, $lote->uuid)) {
                throw new DomainException('Já existe um lote com este código.');
            }

            $payload['codigo'] = $codigo;
        }

        $lote = DB::transaction(fn () => empty($payload)
            ? $lote
            : $this->repository->updateLote($lote, $payload)
        );

        return ['data' => $this->repository->findLoteByUuidOrFail($lote->uuid)];
    }
}
