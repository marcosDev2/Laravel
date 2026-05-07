<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Default;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioDefaultRepository;

class DeleteParametroAppConsumoLimiteDiarioDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioDefaultRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $model = $this->repository->findByUuidOrFail($uuid);

        $this->repository->update($model, [
            'ativo' => false,
        ]);
    }
}
