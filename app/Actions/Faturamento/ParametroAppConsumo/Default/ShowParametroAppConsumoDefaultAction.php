<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Default;

use App\Repositories\Faturamento\ParametroAppConsumoDefaultRepository;

class ShowParametroAppConsumoDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoDefaultRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
