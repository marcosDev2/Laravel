<?php

namespace App\Actions\Protocolo\Lote;

use App\Repositories\Protocolo\ProtocoloRepository;

class ShowLoteAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findLoteByUuidOrFail($uuid)];
    }
}
