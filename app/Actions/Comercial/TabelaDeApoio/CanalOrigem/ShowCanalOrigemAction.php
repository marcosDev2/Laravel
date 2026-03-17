<?php

namespace App\Actions\Comercial\TabelaDeApoio\CanalOrigem;

use App\Repositories\Comercial\CanalOrigemRepository;

class ShowCanalOrigemAction
{
    public function __construct(private readonly CanalOrigemRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
