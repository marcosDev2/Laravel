<?php

namespace App\Actions\Faturamento\ParametroAppConsumo\LimiteDiario\Pessoa;

use App\Repositories\Faturamento\ParametroAppConsumoLimiteDiarioPessoaRepository;

class DeleteParametroAppConsumoLimiteDiarioPessoaAction
{
    public function __construct(private readonly ParametroAppConsumoLimiteDiarioPessoaRepository $repository)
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
