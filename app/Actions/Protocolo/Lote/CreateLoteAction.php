<?php

namespace App\Actions\Protocolo\Lote;

use App\Repositories\Protocolo\ProtocoloRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateLoteAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        $codigo = trim((string) $data['codigo']);

        if ($this->repository->existsLoteByCodigo($codigo)) {
            throw new DomainException('Já existe um lote com este código.');
        }

        $payload = [
            'uuid' => $data['uuid'] ?? (string) Str::uuid(),
            'codigo' => $codigo,
        ];

        $lote = DB::transaction(fn () => $this->repository->createLote($payload));

        return ['data' => $this->repository->findLoteByUuidOrFail($lote->uuid)];
    }
}
