<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\Default;

use App\Repositories\Faturamento\ParametroAppConsumoDefaultRepository;

class DeleteParametroAppConsumoDefaultAction
{
    public function __construct(private readonly ParametroAppConsumoDefaultRepository $repository)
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
