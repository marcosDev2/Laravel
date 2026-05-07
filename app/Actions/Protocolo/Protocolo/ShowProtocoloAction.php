<?php

namespace App\Actions\Protocolo\Protocolo;

use App\Repositories\Protocolo\ProtocoloRepository;

class ShowProtocoloAction
{
    public function __construct(private readonly ProtocoloRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
