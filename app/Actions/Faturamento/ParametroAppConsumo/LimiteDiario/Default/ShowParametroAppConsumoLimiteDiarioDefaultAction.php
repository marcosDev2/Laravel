<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioDefaultRepository;

class ShowParametroAppConsumoLimiteDiarioDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioDefaultRepository $repository)
    {
    }

    public function execute(string $uuid): array
    {
        return ['data' => $this->repository->findByUuidOrFail($uuid)];
    }
}
